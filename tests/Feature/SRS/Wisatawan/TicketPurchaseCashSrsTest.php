<?php

namespace Tests\Feature\SRS\Wisatawan;

use App\Models\TicketOrder;
use App\Models\TicketPayment;
use Illuminate\Foundation\Testing\WithoutMiddleware;
use Tests\Support\PostgresTicketTestCase;

class TicketPurchaseCashSrsTest extends PostgresTicketTestCase
{
    public function test_wisatawan_memilih_cash_dan_melihat_e_tiket_sementara(): void
    {
        // Given: wisatawan memiliki pesanan yang menunggu pembayaran.
        $user = $this->account('wisatawan');
        $this->actingAs($user);

        $payload = $this->payload();
        $payload['booker']['identity_number'] = '3578124509010001';

        $payload['items'][0]['visitors'] = [
            [
                'name' => 'Pengunjung Dewasa',
                'identity_number' => '3578124509010002',
                'age_category' => 'adult',
            ],
        ];

        $payload['visit_date'] = now('Asia/Jakarta')
        ->addDays(3)
        ->toDateString();

        $payload['items'][0]['adult_quantity'] = 1;
        $payload['items'][0]['child_quantity'] = 0;
        $this->get(route('ticket-purchase.index'))
            ->assertOk();

        $this->post(route('ticket-purchase.store'), $payload)
            ->assertSessionHasNoErrors();

        $order = TicketOrder::query()
            ->where('user_id', $user->id)
            ->latest('id')
            ->firstOrFail();

        // Given: berada di halaman pembayaran.
        $this->get(route('ticket-payment.show', $order->code))
            ->assertOk()
            ->assertSee('Pembayaran')
            ->assertSee('Metode Pembayaran');

        // When: memilih metode pembayaran Cash.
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

        // Then: halaman pembayaran menampilkan instruksi Cash.
        $this->get(route('ticket-payment.show', $order->code))
            ->assertOk()
            ->assertSee('KODE PEMBAYARAN CASH')
            ->assertSee('Tunjukkan kode pembayaran kepada petugas saat tiba')
            ->assertSee('E-Tiket Sementara')
            ->assertSee('Lihat E-Tiket Sementara');

        // When: membuka E-Tiket Sementara.
        $this->get(
            route('ticket-payment.e-ticket-temporary', $order->code)
        )
            ->assertOk()
            ->assertSee('E-Tiket Sementara')
            ->assertSee('MENUNGGU PEMBAYARAN')
            ->assertSee('QR Code bukti pemesanan Cash');
    }
}
