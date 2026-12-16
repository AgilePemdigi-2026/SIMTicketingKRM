<?php

namespace Tests\Feature\SRS\Admin;

use App\Models\FacilityReservation;
use App\Models\FacilityReservationPayment;
use App\Models\FacilityReservationRescheduleRequest;
use Illuminate\Support\Carbon;
use Tests\Support\PostgresTicketTestCase;

class ApproveRescheduleRequestSrsTest extends PostgresTicketTestCase
{
    public function test_admin_can_approve_a_reschedule_request(): void
    {
        // Bekukan waktu agar tanggal pengajuan masih valid.
        $this->travelTo(
            Carbon::parse('2026-10-10 09:00:00', 'Asia/Jakarta')
        );

        $admin = $this->account('admin');
        $visitor = $this->account('wisatawan');

        // Given: wisatawan memiliki reservasi yang sudah lunas.
        $reservation = FacilityReservation::create([
            'code' => (string) \Illuminate\Support\Str::uuid(),
            'invoice_number' => 'INV-RSV-20261012-001',
            'user_id' => $visitor->id,
            'id_fasilitas' => 2,
            'id_sesi' => 2,
            'facility_name' => 'Pendopo Utama',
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
            'unit_price' => 10000,
            'total_amount' => 300000,
            'administrative_status' => 'confirmed',
            'capacity_hold_until' => now('Asia/Jakarta')->addDays(3),
        ]);

        FacilityReservationPayment::create([
            'facility_reservation_id' => $reservation->id,
            'method' => 'qris',
            'status' => 'paid',
            'amount' => 300000,
            'paid_at' => now('Asia/Jakarta'),
        ]);

        // Given: terdapat permintaan reschedule yang masih pending.
        $rescheduleRequest = FacilityReservationRescheduleRequest::create([
            'facility_reservation_id' => $reservation->id,
            'user_id' => $visitor->id,
            'original_visit_date' => '2026-10-12',
            'original_id_sesi' => 2,
            'requested_visit_date' => '2026-10-20',
            'requested_id_sesi' => 2,
            'reason' => 'Jadwal kegiatan berubah',
            'status' => 'pending',
        ]);

        $this->actingAs($admin);

        // When: admin membuka halaman manajemen reservasi.
        $this->get(route('admin.reservasi.index'))
            ->assertOk()
            ->assertSee('Permintaan Reschedule')
            ->assertSee('INV-RSV-20261012-001')
            ->assertSee('12 Okt 2026')
            ->assertSee('20 Okt 2026')
            ->assertSee('Jadwal kegiatan berubah')
            ->assertSee('Menunggu Persetujuan')
            ->assertSee('Setujui');

        // When: admin menyetujui permintaan reschedule.
        $response = $this->patch(
            route(
                'admin.reservasi.reschedule.approve',
                $rescheduleRequest->id
            )
        );

        // Then: sistem mengarahkan admin kembali ke halaman reservasi.
        $response->assertRedirect(route('admin.reservasi.index'));

        // Then: status pengajuan berubah menjadi approved.
        $this->assertDatabaseHas(
            'facility_reservation_reschedule_requests',
            [
                'id' => $rescheduleRequest->id,
                'status' => 'approved',
                'reviewed_by' => $admin->id,
            ],
            'pgsql'
        );

        // Then: jadwal reservasi berubah menjadi 20 Oktober 2026.
        $this->assertDatabaseHas(
            'facility_reservations',
            [
                'id' => $reservation->id,
                'visit_date' => '2026-10-20',
                'id_sesi' => 2,
            ],
            'pgsql'
        );

        // Then: halaman menampilkan tanggal reservasi yang baru.
        $this->get(route('admin.reservasi.index'))
            ->assertOk()
            ->assertSee('20 Okt 2026')
            ->assertSee(
                'Pengajuan Reschedule berhasil disetujui.'
            );
    }
}
