<?php

namespace Tests\Feature\SRS\Admin;

use App\Models\FacilityReservation;
use App\Models\FacilityReservationPayment;
use Tests\Support\PostgresTicketTestCase;

class FilterReservationsBeforeUpdatingStatusSrsTest extends PostgresTicketTestCase
{
    public function test_admin_can_filter_reservations_before_updating_status(): void
    {
        $admin = $this->account('admin');
        $visitor = $this->account('wisatawan');

        /*
         * GIVEN: Terdapat reservasi Pendopo Utama
         * tanggal 12 Oktober 2026 dengan pembayaran lunas.
         */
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

        $this->actingAs($admin);

        /*
         * WHEN: Admin menerapkan seluruh filter reservasi.
         */
        $this->get(route('admin.reservasi.index', [
            'tanggal' => '2026-10-12',
            'fasilitas' => 'Pendopo Utama',
            'pembayaran' => 'paid',
            'status' => 'terjadwal',
        ]))
            ->assertOk()
            ->assertSee('INV-RSV-20261012-001')
            ->assertSee('Pendopo Utama')
            ->assertSee('Lunas')
            ->assertSee('Terjadwal')
            ->assertSee('Detail');

        /*
         * WHEN: Admin membuka detail reservasi.
         */
        $this->get(route('admin.reservasi.show', $reservation->id))
            ->assertOk()
            ->assertSee('Detail Reservasi')
            ->assertSee('Informasi Pemesan')
            ->assertSee('Terjadwal')
            ->assertSee('Selesai')
            ->assertSee('Simpan Status');

        /*
         * WHEN: Admin mengubah status menjadi Selesai.
         */
        $this->patch(
            route('admin.reservasi.update-status', $reservation->id),
            [
                'administrative_status' => 'completed',
            ]
        )
            ->assertRedirect(route('admin.reservasi.show', $reservation->id))
            ->assertSessionHas(
                'success',
                'Status reservasi berhasil diperbarui menjadi Selesai.'
            );

        /*
         * THEN: Status reservasi berhasil diperbarui.
         */
        $this->get(route('admin.reservasi.show', $reservation->id))
            ->assertOk()
            ->assertSee('Selesai')
            ->assertSee('Reservasi Telah Selesai');

        $this->assertDatabaseHas('facility_reservations', [
            'id' => $reservation->id,
            'administrative_status' => 'completed',
        ]);
    }
}
