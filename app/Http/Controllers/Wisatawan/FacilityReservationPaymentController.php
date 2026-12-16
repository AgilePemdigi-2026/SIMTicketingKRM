<?php

namespace App\Http\Controllers\Wisatawan;

use App\Http\Controllers\Controller;
use App\Services\FacilityReservationQrisPaymentService;
use App\Services\FacilityReservationQrisStatusSyncService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Models\FacilityReservation;
use App\Models\Fasilitas;
use Barryvdh\DomPDF\Facade\Pdf;

class FacilityReservationPaymentController extends Controller
{
    public function show(
        Request $request,
        string $code,
        FacilityReservationQrisStatusSyncService $syncService
    ): \Illuminate\Http\RedirectResponse|\Illuminate\View\View {

        $reservasi = FacilityReservation::query()
            ->where('code', $code)
            ->where('user_id', $request->user()->getKey())
            ->with('payment.attempts')
            ->firstOrFail();

        $attempt = $reservasi->payment?->attempts
            ->sortByDesc('id')
            ->first();

        if (
            $reservasi->payment?->status === 'pending'
            && $attempt?->status === 'pending'
            && $attempt->expires_at
            && $attempt->expires_at->isPast()
        ) {
            $syncService->syncFor(
                $request->user(),
                $code
            );

            $reservasi->refresh();

            if (
                $reservasi->administrative_status === 'cancelled'
            ) {
                return redirect()->route(
                    'facility-reservation.payment.cancelled',
                    ['code' => $code]
                );
            }
        }

        $fasilitas = Fasilitas::query()
            ->where('id_fasilitas', $reservasi->id_fasilitas)
            ->firstOrFail();

        $sesi = $fasilitas->sesiFasilitas()
            ->where('id_sesi', $reservasi->id_sesi)
            ->firstOrFail();

        return view('wisatawan.reservasi.pembayaran', [
            'reservasi' => $reservasi,
            'fasilitas' => $fasilitas,
            'sesi' => $sesi,
            'tanggal' => $reservasi->visit_date->format('Y-m-d'),
        ]);
    }

    public function cancelled(
        Request $request,
        string $code
    ): \Illuminate\View\View {

        $reservasi = FacilityReservation::query()
            ->where('code', $code)
            ->where('user_id', $request->user()->getKey())
            ->firstOrFail();

        abort_unless(
            $reservasi->administrative_status === 'cancelled',
            404
        );

        return view('wisatawan.reservasi.cancelled', [
            'reservasi' => $reservasi,
        ]);
    }
    /**
     * Membuat atau mengambil kembali QRIS reservasi.
     */
    public function createQris(
        Request $request,
        string $code,
        FacilityReservationQrisPaymentService $service
    ): JsonResponse {

        $attempt = $service->createFor(
            $request->user(),
            $code
        );

        return response()->json([
            'reservation_code' => $code,
            'payment' => [
                'status' => $attempt->status,
                'amount' => (string) $attempt->amount,
                'currency' => $attempt->currency,
                'qr_image_url' => $attempt->qr_image_url,
                'expires_at' =>
                    $attempt->expires_at?->toIso8601String(),
            ],
        ]);
    }

    /**
     * Memeriksa status pembayaran reservasi
     * langsung ke Midtrans Sandbox.
     */
    public function syncQris(
        Request $request,
        string $code,
        FacilityReservationQrisStatusSyncService $service
    ): JsonResponse {

        $attempt = $service->syncFor(
            $request->user(),
            $code
        );

        // Ambil status pembayaran terbaru dari PostgreSQL.
        $payment = $attempt->payment()->firstOrFail();

        return response()->json([
            'reservation_code' => $code,
            'payment' => [
                'status' => $payment->status,
                'attempt_status' => $attempt->status,
                'amount' => (string) $payment->amount,
                'currency' => $attempt->currency,
                'paid_at' =>
                    $payment->paid_at?->toIso8601String(),
                'expires_at' =>
                    $attempt->expires_at?->toIso8601String(),
            ],
        ]);
    }


    public function showInvoice(
        Request $request,
        string $code
    ): \Illuminate\View\View {

        // Invoice hanya bisa dibuka oleh pemilik reservasi.
        $reservasi = FacilityReservation::query()
            ->where('code', $code)
            ->where('user_id', $request->user()->getKey())
            ->with('payment')
            ->firstOrFail();

        // Invoice final hanya tersedia setelah pembayaran lunas.
        abort_unless(
            $reservasi->payment?->status === 'paid',
            403,
            'Invoice final hanya tersedia setelah pembayaran lunas.'
        );

        // Sementara menyediakan variabel yang dipakai Blade lama.
        $fasilitas = Fasilitas::query()
            ->where('id_fasilitas', $reservasi->id_fasilitas)
            ->firstOrFail();

        $sesi = $fasilitas->sesiFasilitas()
            ->where('id_sesi', $reservasi->id_sesi)
            ->firstOrFail();

        return view('wisatawan.reservasi.invoice', [
            'reservasi' => $reservasi,
            'fasilitas' => $fasilitas,
            'sesi' => $sesi,
            'tanggal' => $reservasi->visit_date->format('Y-m-d'),
        ]);
    }

    /**
     * Mengunduh invoice reservasi dalam format PDF.
     * Hanya pemilik reservasi dengan pembayaran lunas.
     */
    public function downloadInvoice(
        Request $request,
        string $code
    ) {
        $reservasi = FacilityReservation::query()
            ->where('code', $code)
            ->where('user_id', $request->user()->getKey())
            ->with('payment')
            ->firstOrFail();

        // Invoice PDF hanya tersedia setelah pembayaran lunas.
        abort_unless(
            $reservasi->payment?->status === 'paid',
            403,
            'Invoice PDF hanya tersedia setelah pembayaran lunas.'
        );

        $fasilitas = Fasilitas::query()
            ->where('id_fasilitas', $reservasi->id_fasilitas)
            ->firstOrFail();

        $sesi = $fasilitas->sesiFasilitas()
            ->where('id_sesi', $reservasi->id_sesi)
            ->firstOrFail();

        // Menggunakan template khusus PDF ukuran A4.
        $pdf = Pdf::loadView(
            'wisatawan.reservasi.invoice-pdf',
            [
                'reservasi' => $reservasi,
                'fasilitas' => $fasilitas,
                'sesi' => $sesi,
            ]
        )->setPaper('a4', 'portrait');

        return $pdf->download(
            'Invoice-' . $reservasi->invoice_number . '.pdf'
        );
    }

}