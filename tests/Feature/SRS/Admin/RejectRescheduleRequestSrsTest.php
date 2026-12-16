<?php

namespace Tests\Feature\SRS\Admin;

use App\Models\FacilityReservation;
use App\Models\FacilityReservationPayment;
use App\Models\FacilityReservationRescheduleRequest;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Tests\Support\PostgresTicketTestCase;

class RejectRescheduleRequestSrsTest extends PostgresTicketTestCase
{
    public function test_admin_can_reject_a_reschedule_request(): void
    {
        // Given: waktu dibekukan sebelum tanggal jadwal baru.
        Carbon::setTestNow(
            Carbon::parse('2026-10-10 09:00:00', 'Asia/Jakarta')
        );

        $admin = $this->account('admin');
        $visitor = $this->account('wisatawan');

        $reservation = FacilityReservation::create([
            'code' => (string) Str::uuid(),
            'invoice_number' => 'INV-RSV-20261012-002',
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

        // When: admin membuka halaman reservasi.
        $this->get(route('admin.reservasi.index'))
            ->assertOk()
            ->assertSee('INV-RSV-20261012-002')
            ->assertSee('12 Okt 2026')
            ->assertSee('20 Okt 2026')
            ->assertSee('Jadwal kegiatan berubah')
            ->assertSee('Menunggu Persetujuan');

        // When: admin menolak pengajuan reschedule.
        $response = $this->patch(
            route(
                'admin.reservasi.reschedule.reject',
                $rescheduleRequest->id
            )
        );

        // Then: admin diarahkan kembali ke halaman reservasi.
        $response
            ->assertRedirect(route('admin.reservasi.index'))
            ->assertSessionHas(
                'success',
                'Pengajuan Reschedule berhasil ditolak.'
            );

        // Then: status pengajuan berubah menjadi rejected.
        $this->assertDatabaseHas(
            'facility_reservation_reschedule_requests',
            [
                'id' => $rescheduleRequest->id,
                'status' => 'rejected',
            ],
            'pgsql'
        );

        // Then: jadwal asli reservasi tidak berubah.
        $this->assertDatabaseHas(
            'facility_reservations',
            [
                'id' => $reservation->id,
                'visit_date' => '2026-10-12',
                'id_sesi' => 2,
            ],
            'pgsql'
        );

        // Then: halaman menampilkan status Ditolak dan tanggal asli.
        $this->get(route('admin.reservasi.index'))
            ->assertOk()
            ->assertSee('INV-RSV-20261012-002')
            ->assertSee('12 Okt 2026')
            ->assertSee('Ditolak');
    }
}
