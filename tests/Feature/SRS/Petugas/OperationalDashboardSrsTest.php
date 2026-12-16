<?php

namespace Tests\Feature\SRS\Petugas;

use App\Models\TicketOrder;
use App\Models\TicketPayment;
use Tests\Support\PostgresTicketTestCase;

class OperationalDashboardSrsTest extends PostgresTicketTestCase
{
    public function test_staff_can_view_operational_dashboard_and_transaction_detail(): void
    {
        // Given: staff is logged in.
        $staff = $this->account('petugas');
        $this->actingAs($staff);

        // And: a visitor has created a pending cash transaction.
        $visitor = $this->account('wisatawan');

        $payload = $this->payload();
        $payload['booker']['name'] = 'Operational Test Visitor';
        $payload['booker']['identity_number'] = '3578124509010001';

        $payload['items'][0]['visitors'] = [
            [
                'name' => 'Operational Test Visitor',
                'identity_number' => '3578124509010002',
                'age_category' => 'adult',
            ],
        ];

        $payload['visit_date'] = now('Asia/Jakarta')
            ->addDays(3)
            ->toDateString();

        $payload['items'][0]['adult_quantity'] = 1;
        $payload['items'][0]['child_quantity'] = 0;

        $this->actingAs($visitor)
            ->post(route('ticket-purchase.store'), $payload)
            ->assertSessionHasNoErrors();

        $order = TicketOrder::query()
            ->where('user_id', $visitor->id)
            ->latest('id')
            ->firstOrFail();

        $this->post(
            route('ticket-payment.select', $order->code),
            ['method' => 'cash']
        )->assertRedirect(
            route('ticket-payment.show', $order->code)
        );

        $payment = TicketPayment::query()
            ->where('ticket_order_id', $order->id)
            ->firstOrFail();

        $this->assertSame('cash', $payment->method);
        $this->assertSame('pending', $payment->status);

        // Given: staff opens the operational dashboard.
        $this->actingAs($staff)
            ->get(route('petugas.dashboard'))
            ->assertOk()
            ->assertSee('Pengunjung Hari Ini')
            ->assertSee('Sudah Check-In')
            ->assertSee('Cash Booking Belum Bayar')
            ->assertSee('Transaksi Hari Ini')
            ->assertSee('Reservasi Hari Ini')
            ->assertSee('Aktivitas Pengunjung Hari Ini');

        // When: staff follows the transaction history link.
        $this->get(route('petugas.riwayat-transaksi.index'))
            ->assertOk()
            ->assertSee('Riwayat Transaksi')
            ->assertSee('Operational Test Visitor')
            ->assertSee('Detail');

        // When: staff opens the transaction detail.
        $this->get(
            route('petugas.riwayat-transaksi.show', $payment->id)
        )
            ->assertOk()
            ->assertSee('Detail Transaksi')
            ->assertSee('Informasi Pengunjung')
            ->assertSee('Operational Test Visitor')
            ->assertSee('Informasi Tiket')
            ->assertSee('Informasi Pembayaran')
            ->assertSee('Informasi Pemrosesan');
    }
}
