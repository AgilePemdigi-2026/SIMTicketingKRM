<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FacilityReservation;
use App\Models\FacilityReservationRescheduleRequest;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;
use App\Models\FacilityReservationPayment;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Barryvdh\DomPDF\Facade\Pdf;
use Symfony\Component\HttpFoundation\Response;

class ReservationController extends Controller
{
    public function show(FacilityReservation $reservation): View
    {
        $reservation->load([
            'payment',
            'pendingRescheduleRequest.originalSession',
            'pendingRescheduleRequest.requestedSession',
        ]);

        $paymentStatus = match ($reservation->payment?->status) {
            'paid' => 'Lunas',
            'pending' => 'Menunggu Pembayaran',
            'expired' => 'Kedaluwarsa',
            'failed' => 'Gagal',
            default => 'Belum Ada Pembayaran',
        };

        $reservationStatus = match ($reservation->administrative_status) {
            'confirmed', 'approved' => 'Terjadwal',
            'completed' => 'Selesai',
            'rejected' => 'Ditolak',
            'cancelled' => 'Dibatalkan',
            'pending' => $reservation->payment?->status === 'paid'
                ? 'Menunggu Verifikasi'
                : 'Menunggu Pembayaran',
            default => ucfirst(str_replace(
                '_',
                ' ',
                $reservation->administrative_status
            )),
        };

        // Masking nomor identitas pada tampilan.
        $identityNumber = (string) $reservation->identity_number;

        $maskedIdentityNumber = mb_strlen($identityNumber) > 4
            ? str_repeat('•', mb_strlen($identityNumber) - 4)
                . mb_substr($identityNumber, -4)
            : $identityNumber;

        return view('admin.reservasi.show', [
            'reservation' => $reservation,
            'paymentStatus' => $paymentStatus,
            'reservationStatus' => $reservationStatus,
            'maskedIdentityNumber' => $maskedIdentityNumber,
        ]);
    }

    public function updateStatus(
        Request $request,
        FacilityReservation $reservation,
        AuditLogService $auditLog
    ): RedirectResponse {
        $data = $request->validate([
            'administrative_status' => [
                'required',
                'in:completed',
            ],
        ]);

        DB::connection('pgsql')->transaction(function () use (
            $request,
            $reservation,
            $data,
            $auditLog
        ): void {
            // Kunci reservasi untuk mencegah perubahan bersamaan.
            $lockedReservation = FacilityReservation::query()
                ->whereKey($reservation->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            // Hanya reservasi Terjadwal yang dapat diselesaikan.
            if (! in_array(
                $lockedReservation->administrative_status,
                ['confirmed', 'approved'],
                true
            )) {
                throw ValidationException::withMessages([
                    'administrative_status' =>
                        'Hanya reservasi Terjadwal yang dapat diubah menjadi Selesai.',
                ]);
            }

            // Pastikan pembayaran benar-benar lunas.
            $payment = FacilityReservationPayment::query()
                ->where(
                    'facility_reservation_id',
                    $lockedReservation->getKey()
                )
                ->lockForUpdate()
                ->first();

            if (! $payment || $payment->status !== 'paid') {
                throw ValidationException::withMessages([
                    'administrative_status' =>
                        'Reservasi belum memiliki pembayaran yang lunas.',
                ]);
            }

            $previousStatus = $lockedReservation->administrative_status;

            // Simpan status baru.
            $lockedReservation->update([
                'administrative_status' => $data['administrative_status'],
            ]);

            // Catat perubahan ke Audit Log.
            $auditLog->record(
                actor: $request->user(),
                module: 'Reservasi',
                action: 'reservation_status_updated',
                description: 'Admin memperbarui status reservasi dari Terjadwal menjadi Selesai.',
                subjectType: 'FacilityReservation',
                subjectId: $lockedReservation->getKey(),
                oldValues: [
                    'administrative_status' => $previousStatus,
                    'payment_status' => $payment->status,
                ],
                newValues: [
                    'administrative_status' => 'completed',
                    'payment_status' => $payment->status,
                ]
            );
        }, 3);

        return redirect()
            ->route('admin.reservasi.show', $reservation->getKey())
            ->with(
                'success',
                'Status reservasi berhasil diperbarui menjadi Selesai.'
            );
    }

    public function approveReschedule(
        Request $request,
        FacilityReservationRescheduleRequest $rescheduleRequest,
        AuditLogService $auditLog
    ): RedirectResponse {
        $data = $request->validate([
            'admin_note' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::connection('pgsql')->transaction(function () use (
            $request,
            $rescheduleRequest,
            $auditLog,
            $data
        ): void {
            $connection = DB::connection('pgsql');

            // Kunci pengajuan agar tidak diproses dua kali.
            $lockedRequest = FacilityReservationRescheduleRequest::on('pgsql')
                ->whereKey($rescheduleRequest->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedRequest->status !== 'pending') {
                throw ValidationException::withMessages([
                    'admin_note' => 'Pengajuan Reschedule sudah diproses.',
                ]);
            }

            // Kunci reservasi asli.
            $reservation = FacilityReservation::query()
                ->whereKey($lockedRequest->facility_reservation_id)
                ->lockForUpdate()
                ->firstOrFail();

            // Pastikan reservasi masih aktif secara administratif.
            if (!in_array(
                $reservation->administrative_status,
                ['confirmed', 'approved'],
                true
            )) {
                throw ValidationException::withMessages([
                    'admin_note' => 'Reservasi tidak lagi memenuhi syarat Reschedule.',
                ]);
            }

            // Pastikan pembayaran tetap lunas.
            $payment = FacilityReservationPayment::on('pgsql')
                ->where('facility_reservation_id', $reservation->getKey())
                ->lockForUpdate()
                ->first();

            if (!$payment || $payment->status !== 'paid') {
                throw ValidationException::withMessages([
                    'admin_note' => 'Pembayaran reservasi belum lunas.',
                ]);
            }

            // Pastikan jadwal asli belum berubah sejak pengajuan dibuat.
            if (
                $reservation->visit_date->toDateString()
                    !== $lockedRequest->original_visit_date->toDateString()
                || (int) $reservation->id_sesi
                    !== (int) $lockedRequest->original_id_sesi
            ) {
                throw ValidationException::withMessages([
                    'admin_note' => 'Jadwal reservasi sudah berubah. Pengajuan perlu diperiksa kembali.',
                ]);
            }

            $requestedDate = $lockedRequest->requested_visit_date
                ->toDateString();

            if ($requestedDate <= now('Asia/Jakarta')->toDateString()) {
                throw ValidationException::withMessages([
                    'admin_note' => 'Tanggal jadwal baru sudah tidak valid.',
                ]);
            }

            // Kunci fasilitas agar pemeriksaan kapasitas
            // tidak bersamaan dengan pembuatan reservasi baru.
            $facility = $connection->table('fasilitas')
                ->where('id_fasilitas', $reservation->id_fasilitas)
                ->lockForUpdate()
                ->first();

            if (!$facility || (int) $facility->status_fasilitas !== 1) {
                throw ValidationException::withMessages([
                    'admin_note' => 'Fasilitas sudah tidak aktif.',
                ]);
            }

            // Pastikan sesi baru masih aktif dan milik fasilitas yang sama.
            $session = $connection->table('sesi_fasilitas')
                ->where('id_sesi', $lockedRequest->requested_id_sesi)
                ->where('id_fasilitas', $reservation->id_fasilitas)
                ->where('status_aktif', 1)
                ->lockForUpdate()
                ->first();

            if (!$session) {
                throw ValidationException::withMessages([
                    'admin_note' => 'Sesi tujuan sudah tidak aktif atau tidak valid.',
                ]);
            }

            // Hitung ulang kapasitas jadwal baru.
            // Reservasi yang sedang dipindahkan tidak ikut dihitung.
            $occupied = $connection->table('facility_reservations')
                ->where('id_sesi', $session->id_sesi)
                ->whereDate('visit_date', $requestedDate)
                ->where('id', '!=', $reservation->getKey())
                ->whereNotIn('administrative_status', [
                    'cancelled',
                    'rejected',
                ])
                ->where(function ($query): void {
                    $query->whereIn('administrative_status', [
                        'approved',
                        'confirmed',
                    ])->orWhere('capacity_hold_until', '>', now());
                })
                ->sum('participant_count');

            if (
                (int) $occupied + (int) $reservation->participant_count
                    > (int) $facility->kapasitas_fasilitas
            ) {
                throw ValidationException::withMessages([
                    'admin_note' => 'Kapasitas jadwal baru tidak mencukupi. Pengajuan belum dapat disetujui.',
                ]);
            }

            // Simpan jadwal lama untuk Audit Log.
            $oldDate = $reservation->visit_date->toDateString();
            $oldSessionId = (int) $reservation->id_sesi;

            // Perbarui snapshot jadwal reservasi.
            $reservation->update([
                'visit_date' => $requestedDate,
                'id_sesi' => $session->id_sesi,
                'session_name' => $session->nama_sesi,
                'start_time' => $session->jam_mulai,
                'end_time' => $session->jam_selesai,
                'duration_minutes' => (int) $session->durasi_menit,
            ]);

            // Tandai pengajuan sebagai disetujui.
            $lockedRequest->update([
                'status' => 'approved',
                'admin_note' => $data['admin_note'] ?? null,
                'reviewed_by' => $request->user()->getKey(),
                'reviewed_at' => now(),
            ]);

            // Catat perubahan ke Audit Log.
            $auditLog->record(
                actor: $request->user(),
                module: 'Reservasi',
                action: 'reschedule_approved',
                description: 'Admin menyetujui pengajuan Reschedule dan memperbarui jadwal reservasi.',
                subjectType: 'FacilityReservationRescheduleRequest',
                subjectId: $lockedRequest->getKey(),
                oldValues: [
                    'status' => 'pending',
                    'visit_date' => $oldDate,
                    'id_sesi' => $oldSessionId,
                ],
                newValues: [
                    'status' => 'approved',
                    'visit_date' => $requestedDate,
                    'id_sesi' => (int) $session->id_sesi,
                    'requested_visit_date' => $requestedDate,
                    'requested_id_sesi' => (int) $session->id_sesi,
                ]
            );
        }, 3);

        return redirect()
            ->route('admin.reservasi.index')
            ->with('success', 'Pengajuan Reschedule berhasil disetujui. Jadwal reservasi telah diperbarui.');
    }


    public function rejectReschedule(
        Request $request,
        FacilityReservationRescheduleRequest $rescheduleRequest,
        AuditLogService $auditLog
    ): RedirectResponse {
        $data = $request->validate([
            'admin_note' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::connection('pgsql')->transaction(function () use (
            $request,
            $rescheduleRequest,
            $auditLog,
            $data
        ): void {
            $lockedRequest = FacilityReservationRescheduleRequest::on('pgsql')
                ->whereKey($rescheduleRequest->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedRequest->status !== 'pending') {
                throw ValidationException::withMessages([
                    'admin_note' => 'Pengajuan Reschedule sudah diproses.',
                ]);
            }

            $lockedRequest->update([
                'status' => 'rejected',
                'admin_note' => $data['admin_note'] ?? null,
                'reviewed_by' => $request->user()->getKey(),
                'reviewed_at' => now(),
            ]);

            $auditLog->record(
                actor: $request->user(),
                module: 'Reservasi',
                action: 'reschedule_rejected',
                description: 'Admin menolak pengajuan Reschedule reservasi fasilitas.',
                subjectType: 'FacilityReservationRescheduleRequest',
                subjectId: $lockedRequest->getKey(),
                oldValues: [
                    'status' => 'pending',
                ],
                newValues: [
                    'status' => 'rejected',
                    'requested_visit_date' => $lockedRequest->requested_visit_date->toDateString(),
                    'requested_id_sesi' => (int) $lockedRequest->requested_id_sesi,
                ]
            );
        }, 3);

        return redirect()
            ->route('admin.reservasi.index')
            ->with('success', 'Pengajuan Reschedule berhasil ditolak.');
    }

    public function index(Request $request): View
    {
        // Validasi parameter filter dari halaman Admin.
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'tanggal' => ['nullable', 'date_format:Y-m-d'],
            'fasilitas' => ['nullable', 'string', 'max:120'],
            'pembayaran' => ['nullable', 'in:paid,unpaid'],
            'status' => [
                'nullable',
                'in:terjadwal,selesai,ditolak,menunggu,kedaluwarsa',
            ],
        ]);

        // Ambil reservasi beserta informasi pembayaran.
        $query = FacilityReservation::query()
            ->with('payment');

        // Pencarian invoice, pemesan, atau fasilitas.
        if (! empty($filters['q'])) {
            $keyword = '%'.$filters['q'].'%';

            $query->where(function (Builder $search) use ($keyword) {
                $search
                    ->where('invoice_number', 'ILIKE', $keyword)
                    ->orWhere('customer_name', 'ILIKE', $keyword)
                    ->orWhere('facility_name', 'ILIKE', $keyword);
            });
        }

        // Filter tanggal penggunaan.
        if (! empty($filters['tanggal'])) {
            $query->whereDate(
                'visit_date',
                $filters['tanggal']
            );
        }

        // Filter jenis fasilitas.
        if (! empty($filters['fasilitas'])) {
            $query->where(
                'facility_name',
                $filters['fasilitas']
            );
        }

        // Filter status pembayaran.
        if (($filters['pembayaran'] ?? null) === 'paid') {
            $query->whereHas('payment', function (Builder $payment) {
                $payment->where('status', 'paid');
            });
        } elseif (($filters['pembayaran'] ?? null) === 'unpaid') {
            $query->where(function (Builder $payment) {
                $payment
                    ->whereDoesntHave('payment')
                    ->orWhereHas('payment', function (Builder $subQuery) {
                        $subQuery->where('status', '!=', 'paid');
                    });
            });
        }

        // Filter status administratif reservasi.
        match ($filters['status'] ?? null) {
            'terjadwal' => $query->whereIn(
                'administrative_status',
                ['confirmed', 'approved']
            ),

            'selesai' => $query->where(
                'administrative_status',
                'completed'
            ),

            'ditolak' => $query->where(
                'administrative_status',
                'rejected'
            ),

            'menunggu' => $query->where(
                'administrative_status',
                'pending'
            ),

            'kedaluwarsa' => $query->where(
                'administrative_status',
                'expired'
            ),

            default => null,
        };

        // Pagination database, 10 reservasi per halaman.
        $reservasi = $query
            ->orderByDesc('created_at')
            ->paginate(10)
            ->withQueryString();

        // Ubah data model menjadi format yang digunakan
        // oleh Blade preview yang sudah tersedia.
        $reservasi->getCollection()->transform(
            function (FacilityReservation $item): array {
                $paymentStatus = match ($item->payment?->status) {
                    'paid' => 'Lunas',
                    'expired' => 'Kedaluwarsa',
                    'failed' => 'Gagal',
                    default => 'Belum Lunas',
                };

                $reservationStatus = match (
                    $item->administrative_status
                ) {
                    'confirmed', 'approved' => 'Terjadwal',
                    'completed' => 'Selesai',
                    'rejected' => 'Ditolak',
                    'pending' => 'Menunggu Pembayaran',
                    'cancelled' => 'Dibatalkan',
                    'expired' => 'Kedaluwarsa',
                    default => ucfirst(
                        str_replace(
                            '_',
                            ' ',
                            $item->administrative_status
                        )
                    ),
                };

                return [
                    'id' => $item->getKey(),
                    'invoice' => $item->invoice_number,
                    'fasilitas' => $item->facility_name,
                    'pemesan' => $item->customer_name,
                    'tanggal' => $item->visit_date
                        ->locale('id')
                        ->translatedFormat('d M Y'),
                    'tanggalFilter' => $item->visit_date->toDateString(),
                    'jam' => substr((string) $item->start_time, 0, 5)
                        .'–'.
                        substr((string) $item->end_time, 0, 5),
                    'total' => $item->total_amount,
                    'pembayaran' => $paymentStatus,
                    'status' => $reservationStatus,
                ];
            }
        );

        // Ambil hanya pengajuan reschedule yang masih pending.
        $permintaan = FacilityReservationRescheduleRequest::query()
            ->with([
                'reservation',
                'originalSession',
                'requestedSession',
            ])
            ->where('status', 'pending')
            ->latest()
            ->get()
            ->map(function (
                FacilityReservationRescheduleRequest $item
            ): array {
                return [
                    'id' => $item->getKey(),
                    'invoice' => $item->reservation->invoice_number,
                    'pemesan' => $item->reservation->customer_name,
                    'fasilitas' => $item->reservation->facility_name,
                    'lama' => $item->original_visit_date
                        ->locale('id')
                        ->translatedFormat('d M Y'),
                    'baru' => $item->requested_visit_date
                        ->locale('id')
                        ->translatedFormat('d M Y'),
                    'alasan' => $item->reason,
                    'status' => 'Menunggu Persetujuan',
                ];
            })
            ->all();

        // Pilihan fasilitas berasal dari data reservasi.
        $fasilitasOptions = FacilityReservation::query()
            ->select('facility_name')
            ->distinct()
            ->orderBy('facility_name')
            ->pluck('facility_name');

        return view('admin.reservasi.index', [
            'reservasi' => $reservasi,
            'permintaan' => $permintaan,
            'fasilitasOptions' => $fasilitasOptions,
        ]);
    }

    public function downloadInvoice(FacilityReservation $reservation): Response
    {
        $reservation->load(['payment']);

        abort_unless(
            $reservation->payment?->status === 'paid',
            404,
            'Invoice hanya tersedia untuk reservasi yang sudah lunas.'
        );

        $sesi = DB::connection('pgsql')
            ->table('sesi_fasilitas')
            ->where('id_sesi', $reservation->id_sesi)
            ->first();

        abort_unless($sesi, 404, 'Data sesi reservasi tidak ditemukan.');

        $pdf = Pdf::loadView('wisatawan.reservasi.invoice-pdf', [
            'reservasi' => $reservation,
            'sesi' => $sesi,
        ]);

        return $pdf->download(
            'Invoice-' . $reservation->invoice_number . '.pdf'
        );
    }
}
