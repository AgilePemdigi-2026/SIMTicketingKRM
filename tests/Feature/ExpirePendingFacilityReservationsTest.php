<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\FacilityReservation;
use App\Models\FacilityReservationPayment;
use App\Services\FacilityReservationService;
use Illuminate\Support\Str;
use Tests\Support\PostgresTicketTestCase;

class ExpirePendingFacilityReservationsTest extends PostgresTicketTestCase
{
    private function createReservation(
        int $participants = 1
    ): FacilityReservation {
        return app(FacilityReservationService::class)->create(
            $this->account('wisatawan'),
            [
                'id_fasilitas' => 1,
                'id_sesi' => 1,
                'tanggal' => now('Asia/Jakarta')
                    ->addDays(3)
                    ->toDateString(),
                'jumlah_peserta' => $participants,
                'nama_pemesan' => 'Tes Scheduler',
                'nomor_identitas' => 'EXP-' . Str::upper(Str::random(16)),
                'nomor_telepon' => '081234567890',
                'email' => 'expiry-' . Str::uuid() . '@example.test',
                'keperluan' => 'Pengujian scheduler',
                'informasi_tambahan' => null,
            ]
        );
    }

    private function expireReservation(
        FacilityReservation $reservation
    ): void {
        $reservation->update([
            'capacity_hold_until' => now()->subMinute(),
        ]);
    }

    public function test_scheduler_expires_pending_reservation_after_deadline(): void
    {
        $reservation = $this->createReservation();

        $this->expireReservation($reservation);

        $this->artisan('reservations:expire-pending')
            ->assertExitCode(0);

        $this->assertSame(
            'expired',
            $reservation->fresh()->administrative_status
        );
    }

    public function test_scheduler_does_not_expire_reservation_before_deadline(): void
    {
        $reservation = $this->createReservation();

        $reservation->update([
            'capacity_hold_until' => now()->addHour(),
        ]);

        $this->artisan('reservations:expire-pending')
            ->assertExitCode(0);

        $this->assertSame(
            'pending',
            $reservation->fresh()->administrative_status
        );
    }

    public function test_scheduler_does_not_expire_paid_reservation(): void
    {
        $reservation = $this->createReservation();

        $this->expireReservation($reservation);

        $reservation->payment()->create([
            'method' => 'qris',
            'status' => 'paid',
            'amount' => $reservation->total_amount,
            'paid_at' => now(),
        ]);

        $this->artisan('reservations:expire-pending')
            ->assertExitCode(0);

        $this->assertSame(
            'pending',
            $reservation->fresh()->administrative_status
        );

        $this->assertSame(
            'paid',
            $reservation->payment->fresh()->status
        );
    }

    public function test_expired_reservation_releases_session_capacity(): void
    {
        $reservation = $this->createReservation(4);

        $this->expireReservation($reservation);

        $this->artisan('reservations:expire-pending')
            ->assertExitCode(0);

        $availability = app(FacilityReservationService::class)
            ->availability(
                (int) $reservation->id_fasilitas,
                (int) $reservation->id_sesi,
                $reservation->visit_date->toDateString()
            );

        $this->assertSame(10, $availability['capacity']);
        $this->assertSame(0, $availability['reserved']);
        $this->assertSame(10, $availability['available']);
    }

    public function test_scheduler_records_reservation_expiry_in_audit_log(): void
    {
        $reservation = $this->createReservation();

        $this->expireReservation($reservation);

        $this->artisan('reservations:expire-pending')
            ->assertExitCode(0);

        $audit = AuditLog::query()
            ->where('module', 'Reservasi')
            ->where('action', 'reservation_expired')
            ->where('subject_type', 'FacilityReservation')
            ->where('subject_id', $reservation->getKey())
            ->first();

        $this->assertNotNull($audit);

        $this->assertSame(
            'pending',
            $audit->old_values['administrative_status']
        );

        $this->assertSame(
            'expired',
            $audit->new_values['administrative_status']
        );
    }

    public function test_running_scheduler_repeatedly_does_not_duplicate_expiry_logs(): void
    {
        $reservation = $this->createReservation();

        $this->expireReservation($reservation);

        $this->artisan('reservations:expire-pending')
            ->assertExitCode(0);

        $this->artisan('reservations:expire-pending')
            ->assertExitCode(0);

        $this->assertSame(
            'expired',
            $reservation->fresh()->administrative_status
        );

        $this->assertSame(
            1,
            AuditLog::query()
                ->where('action', 'reservation_expired')
                ->where('subject_type', 'FacilityReservation')
                ->where('subject_id', $reservation->getKey())
                ->count()
        );
    }
}
