<?php

namespace Tests\Feature\SRS\Wisatawan;

use Tests\Support\PostgresTicketTestCase;

class OrderHistoryEmptySrsTest extends PostgresTicketTestCase
{
    public function test_wisatawan_sees_empty_ticket_and_reservation_history(): void
    {
        $user = $this->account('wisatawan');

        $this->actingAs($user)
            ->get(route('ticket-purchase.orders'))
            ->assertOk()
            ->assertSee('Belum ada pesanan tiket')
            ->assertDontSee('Download E-Tiket')
            ->assertSee('Belum Ada Riwayat Reservasi')
            ->assertDontSee('Download Invoice');
    }
}
