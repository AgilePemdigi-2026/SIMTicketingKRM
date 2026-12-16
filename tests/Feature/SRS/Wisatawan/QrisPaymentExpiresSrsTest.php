<?php

namespace Tests\Feature\SRS\Wisatawan;

use App\Contracts\TicketQrisGateway;
use App\Models\TicketOrder;
use Illuminate\Support\Facades\Http;
use Mockery;
use Tests\Support\PostgresTicketTestCase;

class QrisPaymentExpiresSrsTest extends PostgresTicketTestCase
{
    public function test_qris_payment_expires_and_is_not_marked_as_paid(): void
    {
        // GIVEN: Wisatawan sudah login.
        $user = $this->account('wisatawan');

        $data = $this->payload();

        $data['visit_date'] = now('Asia/Jakarta')
            ->addDays(3)
            ->toDateString();

        $data['booker'] = [
            'name' => 'Nadia Putri',
            'identity_number' => '3578124509010001',
            'phone' => '081234567890',
            'email' => 'nadia.putri@example.com',
        ];

        $data['items'][0]['ticket_reference'] = 'master:5';
        $data['items'][0]['adult_quantity'] = 1;
        $data['items'][0]['child_quantity'] = 0;

        $data['items'][0]['visitors'] = [
            [
                'name' => 'Nadia Putri',
                'identity_number' => '3578124509010001',
                'age_category' => 'adult',
            ],
        ];

        $this->actingAs($user);

        // WHEN: Wisatawan membuat pesanan.
        $this->get(route('ticket-purchase.index'))
            ->assertOk();

        $this->post(
            route('ticket-purchase.store'),
            $data
        )->assertRedirect();

        $order = TicketOrder::where('user_id', $user->id)
            ->latest('id')
            ->firstOrFail();

        // WHEN: Wisatawan memilih QRIS.
        $this->post(
            route('ticket-payment.select', $order->code),
            ['method' => 'qris']
        )->assertRedirect();

        // GIVEN: Gateway QRIS disimulasikan.
        $gateway = Mockery::mock(TicketQrisGateway::class);

        $gateway->shouldReceive('createQris')
            ->once()
            ->andReturn([
                'transaction_id' => 'QRIS-EXPIRED-001',
                'status' => 'pending',
                'qr_image_url' => 'https://example.test/qris.png',
                'qr_string' => 'QRIS-EXPIRED-STRING',
                'expires_at' => now('Asia/Jakarta')
                    ->addMinutes(15)
                    ->toIso8601String(),
            ]);

        $this->app->instance(TicketQrisGateway::class, $gateway);

        // WHEN: Transaksi QRIS dibuat.
        $this->post(
            route('ticket-payment.qris.create', $order->code)
        )->assertRedirect();

        $payment = $order->payment()->firstOrFail();

        $attempt = $payment->gatewayAttempts()
            ->latest('id')
            ->firstOrFail();

        // THEN: Pembayaran masih menunggu.
        $this->assertSame('pending', $payment->status);
        $this->assertSame('pending', $attempt->status);

        $this->get(route('ticket-payment.show', $order->code))
            ->assertOk()
            ->assertSee('Menunggu pembayaran')
            ->assertSee('Batas waktu pembayaran');

        // GIVEN: Waktu pembayaran QRIS telah kedaluwarsa.
        // Midtrans Status API mengembalikan status expire.
        config([
            'midtrans.is_production' => false,
            'midtrans.server_key' => 'SB-Mid-server-test',
        ]);

        Http::fake([
            'https://api.sandbox.midtrans.com/v2/*/status' =>
                Http::response([
                    'order_id' => $attempt->reference_id,
                    'transaction_id' => 'QRIS-EXPIRED-001',
                    'transaction_status' => 'expire',
                    'status_code' => '407',
                    'gross_amount' => (string) $payment->amount,
                    'payment_type' => 'qris',
                    'currency' => 'IDR',
                ], 200),
        ]);

        // WHEN: Wisatawan menyinkronkan status pembayaran.
        $this->post(
            route('ticket-payment.qris.sync', $order->code)
        )->assertRedirect();

        $attempt->refresh();
        $payment->refresh();
        $order->refresh();

        // THEN: Transaksi QRIS kedaluwarsa,
        // tetapi pembayaran dan pesanan tidak dianggap lunas.
        $this->assertSame('expired', $attempt->status);
        $this->assertSame('pending', $payment->status);
        $this->assertSame('pending_payment', $order->status);

        // WHEN: Wisatawan memuat ulang halaman pembayaran.
        $response = $this->get(route('ticket-payment.show', $order->code));

        $response->assertOk()
            ->assertSee('Kedaluwarsa');
    }
}
