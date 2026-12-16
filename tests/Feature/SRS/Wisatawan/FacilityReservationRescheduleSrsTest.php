<?php

namespace Tests\Feature\SRS\Wisatawan;

use App\Models\FacilityReservation;
use App\Models\FacilityReservationPayment;
use App\Models\FacilityReservationRescheduleRequest;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\Support\PostgresTicketTestCase;

class FacilityReservationRescheduleSrsTest extends PostgresTicketTestCase
{
    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_wisatawan_can_submit_reschedule_request(): void
    {
        // Simulasikan tanggal sebelum jadwal reservasi.
        Carbon::setTestNow(
            Carbon::parse('2026-10-01 09:00:00', 'Asia/Jakarta')
        );

        $user = $this->account('wisatawan');

        // Buat sesi tambahan khusus untuk kebutuhan skenario.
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

        // Reservasi awal: 12 Oktober 2026.
        $reservation = FacilityReservation::create([
            'code' => (string) \Illuminate\Support\Str::uuid(),
            'invoice_number' => 'RSV-SRS-RESCHEDULE-001',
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

        // Reschedule hanya dapat diajukan jika pembayaran sudah lunas.
        FacilityReservationPayment::create([
            'facility_reservation_id' => $reservation->id,
            'method' => 'qris',
            'status' => 'paid',
            'amount' => '300000.00',
            'paid_at' => now(),
        ]);

        // Buka halaman pengajuan reschedule.
        $this->actingAs($user)
            ->get(route(
                'wisatawan.reservasi.reschedule.create',
                ['code' => $reservation->code]
            ))
            ->assertOk()
            ->assertSee('Reschedule Reservasi')
            ->assertSee('12 Oktober 2026')
            ->assertSee('13:00–15:00');

        // Kirim pengajuan jadwal baru.
        $this->post(route(
            'wisatawan.reservasi.reschedule.store',
            ['code' => $reservation->code]
        ), [
            'requested_visit_date' => '2026-10-20',
            'requested_id_sesi' => 3,
            'reason' => 'Jadwal kegiatan berubah',
        ])->assertRedirect(route(
            'wisatawan.reservasi.reschedule.create',
            ['code' => $reservation->code]
        ));

        // Pastikan pengajuan tersimpan.
        $this->assertDatabaseHas('facility_reservation_reschedule_requests', [
            'facility_reservation_id' => $reservation->id,
            'user_id' => $user->getKey(),
            'original_id_sesi' => 2,
            'requested_id_sesi' => 3,
            'reason' => 'Jadwal kegiatan berubah',
            'status' => 'pending',
        ], 'pgsql');

        // Buka kembali halaman untuk memeriksa status pengajuan.
        $this->get(route(
            'wisatawan.reservasi.reschedule.create',
            ['code' => $reservation->code]
        ))
            ->assertOk()
            ->assertSee('Menunggu Persetujuan')
            ->assertSee('20 Oktober 2026')
            ->assertSee('Jadwal kegiatan berubah');
    }
}
