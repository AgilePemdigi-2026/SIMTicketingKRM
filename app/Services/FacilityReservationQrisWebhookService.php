<?php

namespace App\Services;

use App\Models\FacilityReservation;
use App\Models\FacilityReservationPayment;
use App\Models\FacilityReservationPaymentAttempt;
use App\Support\TicketPurchaseDatabase;
use Illuminate\Database\Connection;

class FacilityReservationQrisWebhookService
{
    public function __construct(
        private TicketPurchaseDatabase $database
    ) {}

    /**
     * Memproses notifikasi pembayaran reservasi.
     *
     * PENTING:
     * Signature webhook wajib diverifikasi oleh
     * controller sebelum method ini dipanggil.
     */
    public function handle(array $payload): void
    {
        abort_unless(
            ($payload['payment_type'] ?? null) === 'qris',
            422,
            'Metode pembayaran tidak sesuai.'
        );

        abort_unless(
            ($payload['currency'] ?? null) === 'IDR',
            422,
            'Mata uang tidak sesuai.'
        );

        $referenceId = $payload['order_id'] ?? null;
        $providerId = $payload['transaction_id'] ?? null;
        $status = $payload['transaction_status'] ?? null;

        abort_unless(
            is_string($referenceId) && trim($referenceId) !== '',
            422,
            'Referensi pembayaran tidak valid.'
        );

        abort_unless(
            is_string($providerId) && trim($providerId) !== '',
            422,
            'ID transaksi pembayaran tidak valid.'
        );

        abort_unless(
            is_string($status) &&
            in_array($status, [
                'pending',
                'settlement',
                'expire',
                'deny',
                'cancel',
            ], true),
            422,
            'Status transaksi tidak valid.'
        );

        abort_unless(
            array_key_exists('gross_amount', $payload),
            422,
            'Nominal pembayaran tidak tersedia.'
        );

        // Cari transaksi di tabel pembayaran reservasi,
        // bukan tabel pembayaran tiket.
        $attempt = FacilityReservationPaymentAttempt::query()
            ->where('reference_id', $referenceId)
            ->firstOrFail();

        $payment = $attempt->payment()->firstOrFail();

        $connection = $this->database->connection();

        $connection->transaction(
                function () use (
                    $connection,
                    $attempt,
                    $payment,
                    $payload,
                    $providerId,
                    $status
                ) {
                // Lock berurutan untuk menjaga konsistensi.
                $reservation = FacilityReservation::query()
                    ->whereKey($payment->facility_reservation_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $lockedPayment = FacilityReservationPayment::query()
                    ->whereKey($payment->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

                $lockedAttempt = FacilityReservationPaymentAttempt::query()
                    ->whereKey($attempt->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

                abort_unless(
                    (string) $lockedPayment->facility_reservation_id
                        === (string) $reservation->getKey()
                    &&
                    (string) $lockedAttempt->facility_reservation_payment_id
                        === (string) $lockedPayment->getKey(),
                    409,
                    'Relasi pembayaran tidak sesuai.'
                );

                abort_unless(
                    $lockedPayment->method === 'qris'
                        && $lockedAttempt->currency === 'IDR',
                    422,
                    'Metode atau mata uang tidak valid.'
                );

                // Nominal harus cocok di seluruh catatan.
                $amounts = [
                    $payload['gross_amount'],
                    $lockedAttempt->amount,
                    $lockedPayment->amount,
                    $reservation->total_amount,
                ];

                $normalized = array_map(
                    fn ($amount) => $this->normalizeAmount($amount),
                    $amounts
                );

                abort_if(
                    in_array(null, $normalized, true)
                        || count(array_unique($normalized)) !== 1,
                    422,
                    'Nominal pembayaran tidak sesuai.'
                );

                // Jangan menerima ID Midtrans berbeda.
                abort_if(
                    $lockedAttempt->provider_payment_id !== null
                        && $lockedAttempt->provider_payment_id
                            !== $providerId,
                    409,
                    'ID transaksi Midtrans tidak sesuai.'
                );

                // Pembayaran yang sudah lunas tidak
                // boleh diproses ulang.
                if ($lockedPayment->status === 'paid') {
                    return;
                }

                if ($status === 'pending') {
                    if (!in_array(
                        $lockedAttempt->status,
                        ['expired', 'failed', 'cancelled', 'paid'],
                        true
                    )) {
                        $lockedAttempt->update([
                            'status' => 'pending',
                            'provider_payment_id' => $providerId,
                        ]);
                    }

                    return;
                }

                // Pembayaran gagal, dibatalkan, atau kedaluwarsa.
                if (in_array(
                    $status,
                    ['expire', 'deny', 'cancel'],
                    true
                )) {
                    $attemptStatus = match ($status) {
                        'expire' => 'expired',
                        'deny' => 'failed',
                        'cancel' => 'cancelled',
                    };

                    $lockedAttempt->update([
                        'status' => $attemptStatus,
                        'provider_payment_id' => $providerId,
                    ]);

                    if (
                        $status === 'expire'
                        && $reservation->administrative_status === 'pending'
                    ) {
                        $reservation->update([
                            'administrative_status' => 'cancelled',
                        ]);
                    }

                    return;
                }

                // Hanya settlement yang boleh dianggap lunas.
                if ($status !== 'settlement') {
                    return;
                }

                abort_unless(
                    (string) $payload['status_code'] === '200',
                    422,
                    'Status pembayaran tidak valid.'
                );

                abort_unless(
                    ($payload['fraud_status'] ?? null) === 'accept',
                    422,
                    'Status keamanan transaksi tidak valid.'
                );

                abort_unless(
                    $lockedPayment->status === 'pending',
                    409,
                    'Status pembayaran tidak dapat dikonfirmasi.'
                );

                $paidAt = now();

                // Simpan status sebelum settlement.
                $previousStatus = $lockedPayment->status;
                $previousAdministrativeStatus = $reservation->administrative_status;

                // Settlement Midtrans benar-benar diterima.
                // Status pembayaran dan attempt tetap harus dicatat lunas.
                $lockedAttempt->update([
                    'status' => 'paid',
                    'provider_payment_id' => $providerId,
                    'paid_at' => $paidAt,
                ]);

                $lockedPayment->update([
                    'status' => 'paid',
                    'paid_at' => $paidAt,
                ]);

                // Tentukan apakah reservasi masih boleh dikonfirmasi.
                $reservationCanBeConfirmed = in_array(
                    $previousAdministrativeStatus,
                    ['approved', 'confirmed'],
                    true
                );

                $followUpReason = match ($previousAdministrativeStatus) {
                    'expired' => 'Reservasi telah kedaluwarsa.',
                    'cancelled' => 'Reservasi telah dibatalkan.',
                    'rejected' => 'Reservasi telah ditolak.',
                    default => null,
                };

                if ($previousAdministrativeStatus === 'pending') {

                    // Periksa apakah batas waktu pembayaran masih berlaku.
                    if ($reservation->capacity_hold_until?->isFuture()) {

                        // Periksa ulang kapasitas sebelum konfirmasi.
                        if ($this->hasCapacityForReservation(
                            $connection,
                            $reservation
                        )) {

                            $reservation->update([
                                'administrative_status' => 'confirmed',
                            ]);

                            $reservationCanBeConfirmed = true;

                        } else {

                            // Pembayaran tetap lunas, tetapi reservasi
                            // tidak dikonfirmasi otomatis.
                            $followUpReason = 'Kapasitas sesi tidak lagi mencukupi.';
                        }

                    } else {

                        // Jangan mengaktifkan kembali reservasi
                        // yang masa capacity hold-nya sudah habis.
                        $reservation->update([
                            'administrative_status' => 'expired',
                        ]);

                        $followUpReason = 'Batas waktu pembayaran telah berakhir.';
                    }
                }

                // Pembayaran masuk tetapi reservasi tidak dapat
                // dikonfirmasi otomatis harus ditindaklanjuti Admin.
                $requiresFollowUp = ! $reservationCanBeConfirmed;

                $action = $requiresFollowUp
                    ? 'reservation_payment_received_unconfirmed'
                    : 'reservation_payment_confirmed';

                $description = $requiresFollowUp
                    ? 'Pembayaran QRIS berhasil diterima, tetapi reservasi tidak dikonfirmasi otomatis. Status reservasi: '
                        . $reservation->administrative_status
                        . '. '
                        . ($followUpReason ?? 'Status reservasi tidak memungkinkan konfirmasi otomatis.')
                        . ' Perlu tindak lanjut Admin.'
                    : 'Pembayaran QRIS reservasi berhasil dikonfirmasi oleh sistem.';

                // Catat seluruh perubahan pembayaran dan reservasi.
                app(AuditLogService::class)->record(
                    actor: null,
                    module: 'Reservasi',
                    action: $action,
                    description: $description,
                    subjectType: 'FacilityReservationPayment',
                    subjectId: $lockedPayment->getKey(),
                    oldValues: [
                        'status' => $previousStatus,
                        'administrative_status' => $previousAdministrativeStatus,
                    ],
                    newValues: [
                        'status' => $lockedPayment->status,
                        'method' => $lockedPayment->method,
                        'amount' => (string) $lockedPayment->amount,
                        'paid_at' => $paidAt->toIso8601String(),
                        'administrative_status' => $reservation->administrative_status,
                    ]
                );
            },
            3
        );
    }

    /**
     * Memeriksa ulang kapasitas sesi ketika settlement diterima.
     *
     * Lock fasilitas dan sesi menggunakan urutan yang sama
     * dengan FacilityReservationService untuk mencegah
     * pemesanan bersamaan melebihi kapasitas.
     */
    private function hasCapacityForReservation(
        Connection $connection,
        FacilityReservation $reservation
    ): bool {

        // Lock fasilitas terlebih dahulu.
        $facility = $connection->table('fasilitas')
            ->where('id_fasilitas', $reservation->id_fasilitas)
            ->lockForUpdate()
            ->first();

        if (!$facility) {
            return false;
        }

        // Kemudian lock sesi.
        $session = $connection->table('sesi_fasilitas')
            ->where('id_sesi', $reservation->id_sesi)
            ->where('id_fasilitas', $reservation->id_fasilitas)
            ->lockForUpdate()
            ->first();

        if (!$session) {
            return false;
        }

        // Hitung reservasi lain yang masih menggunakan kapasitas.
        // Reservasi yang sedang diproses dikecualikan.
        $occupied = $connection->table('facility_reservations')
            ->where('id_sesi', $session->id_sesi)
            ->whereDate(
                'visit_date',
                $reservation->visit_date->toDateString()
            )
            ->where('id', '!=', $reservation->getKey())
            ->whereNotIn('administrative_status', [
                'cancelled',
                'rejected',
            ])
            ->where(function ($query) {
                $query->whereIn('administrative_status', [
                    'approved',
                    'confirmed',
                ])->orWhere(
                    'capacity_hold_until',
                    '>',
                    now()
                );
            })
            ->sum('participant_count');

        // Kapasitas harus cukup untuk reservasi ini
        // ditambah seluruh reservasi lainnya.
        return (
            (int) $occupied + (int) $reservation->participant_count
        ) <= (int) $facility->kapasitas_fasilitas;
    }

    private function normalizeAmount(mixed $value): ?string
    {
        if (!is_string($value) && !is_int($value)) {
            return null;
        }

        $amount = (string) $value;

        if (!preg_match('/\A\d+(?:\.\d{1,2})?\z/D', $amount)) {
            return null;
        }

        [$whole, $decimal] = array_pad(
            explode('.', $amount, 2),
            2,
            ''
        );

        return (ltrim($whole, '0') ?: '0')
            . '.'
            . str_pad($decimal, 2, '0');
    }
}
