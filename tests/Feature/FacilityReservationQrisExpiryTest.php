<?php

namespace Tests\Feature;

use App\Models\FacilityReservationPaymentAttempt;
use App\Services\FacilityReservationService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Tests\Support\PostgresTicketTestCase;

class FacilityReservationQrisExpiryTest extends PostgresTicketTestCase
{
    private function createAttempt(
        string $status,
        ?Carbon $expiresAt,
        int $dateOffset
    ): FacilityReservationPaymentAttempt {
        $user = $this->account('wisatawan');

        $reservation = app(FacilityReservationService::class)->create(
            $user,
            [
                'id_fasilitas' => 1,
                'id_sesi' => 1,
                'tanggal' => now('Asia/Jakarta')
                    ->addDays($dateOffset)
                    ->toDateString(),
                'jumlah_peserta' => 1,
                'nama_pemesan' => 'Tes Scheduler',
                'nomor_identitas' => 'TEST-'.$dateOffset,
                'nomor_telepon' => '081234567890',
                'email' => "scheduler{$dateOffset}@example.test",
                'keperluan' => 'Pengujian scheduler',
                'informasi_tambahan' => null,
            ]
        );

        $payment = $reservation->payment()->create([
            'method' => 'qris',
            'status' => 'pending',
            'amount' => $reservation->total_amount,
        ]);

        return $payment->attempts()->create([
            'reference_id' => (string) Str::uuid(),
            'currency' => 'IDR',
            'amount' => $payment->amount,
            'status' => $status,
            'expires_at' => $expiresAt,
            'paid_at' => $status === 'paid' ? now() : null,
        ]);
    }

    public function test_scheduler_expires_only_pending_attempts_past_expiration(): void
    {
        $expiredAttempt = $this->createAttempt(
            'pending',
            now()->subMinute(),
            2
        );

        $activeAttempt = $this->createAttempt(
            'pending',
            now()->addHour(),
            3
        );

        $paidAttempt = $this->createAttempt(
            'paid',
            now()->subMinute(),
            4
        );

        $noExpiryAttempt = $this->createAttempt(
            'pending',
            null,
            5
        );

        $this->artisan('reservations:expire-qris-attempts')
            ->assertExitCode(0);

        $this->assertSame(
            'expired',
            $expiredAttempt->fresh()->status
        );

        $this->assertSame(
            'pending',
            $activeAttempt->fresh()->status
        );

        $this->assertSame(
            'paid',
            $paidAttempt->fresh()->status
        );

        $this->assertSame(
            'pending',
            $noExpiryAttempt->fresh()->status
        );

        // Status pembayaran induk tidak ikut diubah.
        $this->assertSame(
            'pending',
            $expiredAttempt->payment->fresh()->status
        );
    }
}