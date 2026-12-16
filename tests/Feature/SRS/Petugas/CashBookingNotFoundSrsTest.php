<?php

namespace Tests\Feature\SRS\Petugas;

use Tests\Support\PostgresTicketTestCase;

class CashBookingNotFoundSrsTest extends PostgresTicketTestCase
{
    public function test_staff_sees_message_when_cash_booking_is_not_found(): void
    {
        // Given: petugas membuka halaman pencarian pembayaran.
        $staff = $this->account('petugas');
        $this->actingAs($staff);

        // When: petugas mencari kode Cash yang tidak terdaftar.
        $response = $this->get(route('ticket-payment.staff.index', [
            'q' => 'CASH-TIDAK-ADA',
            'by' => 'code',
        ]));

        // Then: transaksi tidak ditemukan.
        $response
            ->assertOk()
            ->assertSee('Transaksi tidak ditemukan')
            ->assertDontSee('Data Booking Ditemukan');
    }
}
