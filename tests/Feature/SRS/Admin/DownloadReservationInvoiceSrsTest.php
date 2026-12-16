<?php

namespace Tests\Feature\SRS\Admin;

use App\Models\FacilityReservation;
use App\Models\FacilityReservationPayment;
use Tests\Support\PostgresTicketTestCase;

class DownloadReservationInvoiceSrsTest extends PostgresTicketTestCase
{
    public function test_admin_can_download_reservation_invoice(): void
    {
        $admin = $this->account('admin');
        $visitor = $this->account('wisatawan');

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

        $this->get(route('admin.reservasi.index'))
            ->assertOk()
            ->assertSee('INV-RSV-20261012-001');

        $this->get(route('admin.reservasi.show', $reservation->id))
            ->assertOk()
            ->assertSee('Detail Reservasi')
            ->assertSee('Cetak Invoice');

        $response = $this->get(
            route('admin.reservasi.download-invoice', $reservation->id)
        );

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');

        $this->assertStringStartsWith(
            '%PDF-',
            $response->getContent()
        );
    }
}
