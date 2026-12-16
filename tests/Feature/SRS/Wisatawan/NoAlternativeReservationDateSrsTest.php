<?php

namespace Tests\Feature\SRS\Wisatawan;

use App\Models\FacilityReservation;
use App\Models\FacilityReservationPayment;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\PostgresTicketTestCase;

class NoAlternativeReservationDateSrsTest extends PostgresTicketTestCase
{
    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_reschedule_is_rejected_when_alternative_date_is_full(): void
    {
        Carbon::setTestNow(
            Carbon::parse('2026-10-01 09:00:00', 'Asia/Jakarta')
        );

        $user = $this->account('wisatawan');

        // Sesi alternatif 13.00–15.00.
        DB::connection('pgsql')
            ->table('sesi_fasilitas')
            ->insert([
                'id_sesi' => 3,
                'id_fasilitas' => 2,
                'nama_sesi' => 'Siang',
                'jam_mulai' => '13:00:00',
                'jam_selesai' => '15:00:00',
                'durasi_menit' => 120,
                'harga_sesi' => 15000,
                'status_aktif' => 1,
            ]);

        DB::connection('pgsql')->select(
            "SELECT setval(
                pg_get_serial_sequence('sesi_fasilitas', 'id_sesi'),
                (SELECT MAX(id_sesi) FROM sesi_fasilitas),
                true
            )"
        );

        // Reservasi awal milik wisatawan: 12 Oktober 2026.
        $reservation = FacilityReservation::create([
            'code' => (string) Str::uuid(),
            'invoice_number' => 'RSV-SRS-FULL-001',
            'user_id' => $user->getKey(),
            'id_fasilitas' => 2,
            'id_sesi' => 2,
            'facility_name' => 'Kolam Renang',
            'session_name' => 'Pagi',
            'visit_date' => '2026-10-12',
            'start_time' => '10:00:00',
            'end_time' => '11:00:00',
            'duration_minutes' => 60,
            'participant_count' => 30,
            'customer_name' => 'Nadia Putri',
            'identity_number' => '3578124509010001',
            'phone' => '081234567890',
            'email' => 'nadia.putri@example.com',
            'purpose' => 'Pertemuan komunitas',
            'additional_information' => null,
            'unit_price' => '10000.00',
            'total_amount' => '300000.00',
            'administrative_status' => 'approved',
            'capacity_hold_until' => now()->addDays(30),
        ]);

        FacilityReservationPayment::create([
            'facility_reservation_id' => $reservation->id,
            'method' => 'qris',
            'status' => 'paid',
            'amount' => '300000.00',
            'paid_at' => now(),
        ]);

        // Reservasi lain memenuhi seluruh kapasitas tanggal 20 Oktober.
        FacilityReservation::create([
            'code' => (string) Str::uuid(),
            'invoice_number' => 'RSV-SRS-FULL-002',
            'user_id' => $this->account('wisatawan')->getKey(),
            'id_fasilitas' => 2,
            'id_sesi' => 3,
            'facility_name' => 'Kolam Renang',
            'session_name' => 'Siang',
            'visit_date' => '2026-10-20',
            'start_time' => '13:00:00',
            'end_time' => '15:00:00',
            'duration_minutes' => 120,
            'participant_count' => 50,
            'customer_name' => 'Peserta Uji Kapasitas',
            'identity_number' => '3578124509010002',
            'phone' => '081234567891',
            'email' => 'peserta@example.com',
            'purpose' => 'Uji kapasitas',
            'additional_information' => null,
            'unit_price' => '15000.00',
            'total_amount' => '750000.00',
            'administrative_status' => 'approved',
            'capacity_hold_until' => now()->addDays(30),
        ]);

        // Halaman reschedule tetap dapat dibuka.
        $this->actingAs($user)
            ->get(route(
                'wisatawan.reservasi.reschedule.create',
                ['code' => $reservation->code]
            ))
            ->assertOk()
            ->assertSee('Reschedule Reservasi')
            ->assertSee('12 Oktober 2026');

        // Pastikan kapasitas tanggal alternatif memang habis.
        $availability = app(\App\Services\FacilityReservationService::class)
            ->availability(2, 3, '2026-10-20');

        $this->assertSame(50, $availability['capacity']);
        $this->assertSame(50, $availability['reserved']);
        $this->assertSame(0, $availability['available']);

        // Pengajuan harus ditolak karena kapasitas tidak mencukupi.
        $this->from(route(
            'wisatawan.reservasi.reschedule.create',
            ['code' => $reservation->code]
        ))
            ->post(route(
                'wisatawan.reservasi.reschedule.store',
                ['code' => $reservation->code]
            ), [
                'requested_visit_date' => '2026-10-20',
                'requested_id_sesi' => 3,
                'reason' => 'Jadwal kegiatan berubah',
            ])
            ->assertRedirect(route(
                'wisatawan.reservasi.reschedule.create',
                ['code' => $reservation->code]
            ))
            ->assertSessionHasErrors('requested_id_sesi');

        // Tidak boleh ada pengajuan reschedule yang tersimpan.
        $this->assertDatabaseMissing(
            'facility_reservation_reschedule_requests',
            [
                'facility_reservation_id' => $reservation->id,
                'requested_visit_date' => '2026-10-20',
            ],
            'pgsql'
        );
    }
}
