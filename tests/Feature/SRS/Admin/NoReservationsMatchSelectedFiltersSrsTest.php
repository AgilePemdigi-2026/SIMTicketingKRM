<?php

namespace Tests\Feature\SRS\Admin;

use App\Models\FacilityReservation;
use App\Models\FacilityReservationPayment;
use Tests\Support\PostgresTicketTestCase;

class NoReservationsMatchSelectedFiltersSrsTest extends PostgresTicketTestCase
{
    public function test_admin_sees_empty_state_when_no_reservations_match_filters(): void
    {
        $admin = $this->account('admin');
        $visitor = $this->account('wisatawan');

        // Given: terdapat reservasi Pendopo Utama yang sudah lunas dan selesai,
        // tetapi tanggal penggunaannya bukan 1 Januari 2020.
        $reservation = FacilityReservation::create([
            'code' => (string) \Illuminate\Support\Str::uuid(),
            'invoice_number' => 'INV-RSV-FILTER-001',
            'user_id' => $visitor->id,
            'id_fasilitas' => 2,
            'id_sesi' => 2,
            'facility_name' => 'Pendopo Utama',
            'session_name' => 'Pagi',
            'visit_date' => now('Asia/Jakarta')->addDays(5)->toDateString(),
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
            'administrative_status' => 'completed',
            'capacity_hold_until' => now('Asia/Jakarta')->addDays(3),
        ]);

        FacilityReservationPayment::create([
            'facility_reservation_id' => $reservation->id,
            'method' => 'qris',
            'status' => 'paid',
            'amount' => 300000,
            'paid_at' => now('Asia/Jakarta'),
        ]);

        $this->actingAs($admin);

        // When: admin menerapkan seluruh filter.
        $response = $this->get(route('admin.reservasi.index', [
            'tanggal' => '2020-01-01',
            'fasilitas' => 'Pendopo Utama',
            'pembayaran' => 'paid',
            'status' => 'selesai',
        ]));

        // Then: sistem menampilkan kondisi data kosong.
        $response
            ->assertOk()
            ->assertSee('Tidak ada data reservasi yang ditemukan.')
            ->assertDontSee('INV-RSV-FILTER-001')
            ->assertDontSee('Detail');
    }
}
