<?php

namespace Tests\Feature\SRS\Wisatawan;

use App\Contracts\TicketQrisGateway;
use App\Models\IssuedTicket;
use App\Models\TicketOrder;
use App\Services\TicketQrisWebhookService;
use Illuminate\Support\Facades\URL;
use Mockery;
use Tests\Support\PostgresTicketTestCase;

class TicketPurchaseQrisSrsTest extends PostgresTicketTestCase
{
    public function test_wisatawan_can_purchase_tickets_using_qris_until_e_ticket_is_issued(): void
    {
        // GIVEN: Wisatawan sudah login.
        $user = $this->account('wisatawan');

        $data = $this->payload();

        $data['visit_date'] = '2026-12-20';

        $data['booker'] = [
            'name' => 'Nadia Putri',
            'identity_number' => '3578124509010001',
            'phone' => '081234567890',
            'email' => 'nadia.putri@example.com',
        ];

        $data['items'][0]['ticket_reference'] = 'master:5';
        $data['items'][0]['adult_quantity'] = 2;
        $data['items'][0]['child_quantity'] = 1;

        $data['items'][0]['visitors'] = [
            [
                'name' => 'Nadia Putri',
                'identity_number' => '3578124509010001',
                'age_category' => 'adult',
            ],
            [
                'name' => 'Raka Pratama',
                'identity_number' => '3578011203980002',
                'age_category' => 'adult',
            ],
            [
                'name' => 'Dina Putri',
                'identity_number' => '3578124405150003',
                'age_category' => 'child',
            ],
        ];

        $this->actingAs($user);

        // WHEN: Wisatawan membuka halaman pembelian tiket.
        $this->get(route('ticket-purchase.index'))
            ->assertOk();

        // WHEN: Wisatawan mengirim data pembelian.
        $response = $this->post(
            route('ticket-purchase.store'),
            $data
        );

        // THEN: Pesanan berhasil dibuat.
        $response->assertRedirect();

        $order = TicketOrder::where('user_id', $user->id)
            ->latest('id')
            ->firstOrFail();

        $this->assertSame('pending_payment', $order->status);
        $this->assertSame('50000.00', (string) $order->total);

        $this->assertDatabaseCount('ticket_order_visitors', 3);

        $this->assertDatabaseHas('ticket_order_visitors', [
            'name' => 'Nadia Putri',
            'identity_number' => '3578124509010001',
        ]);

        $this->assertDatabaseHas('ticket_order_visitors', [
            'name' => 'Raka Pratama',
            'identity_number' => '3578011203980002',
        ]);

        $this->assertDatabaseHas('ticket_order_visitors', [
            'name' => 'Dina Putri',
            'identity_number' => '3578124405150003',
        ]);

        // WHEN: Wisatawan memilih metode pembayaran QRIS.
        $this->post(
            route('ticket-payment.select', $order->code),
            ['method' => 'qris']
        )->assertRedirect();

        // GIVEN: Gateway QRIS disimulasikan.
        $gateway = Mockery::mock(TicketQrisGateway::class);

        $gateway->shouldReceive('createQris')
            ->once()
            ->andReturn([
                'transaction_id' => 'QRIS-TEST-001',
                'status' => 'pending',
                'qr_image_url' => 'https://example.test/qris.png',
                'qr_string' => 'QRIS-TEST-STRING',
            ]);

        $this->app->instance(TicketQrisGateway::class, $gateway);

        // WHEN: QRIS dibuat.
        $this->post(
            route('ticket-payment.qris.create', $order->code)
        )->assertRedirect();

        $payment = $order->payment()->firstOrFail();

        $attempt = $payment->gatewayAttempts()
            ->latest('id')
            ->firstOrFail();

        // THEN: Pembayaran masih menunggu.
        $this->assertSame('pending', $attempt->status);
        $this->assertSame('pending', $payment->status);

        $this->get(route('ticket-payment.show', $order->code))
            ->assertOk()
            ->assertSee('Menunggu pembayaran')
            ->assertSee('Batas waktu pembayaran')
            ->assertSee('QRIS')
            ->assertSee('https://example.test/qris.png');

        // GIVEN: Gateway menerima pembayaran QRIS.
        // WHEN: Webhook settlement disimulasikan.
        app(TicketQrisWebhookService::class)->handle([
            'order_id' => $attempt->reference_id,
            'transaction_id' => 'QRIS-TEST-001',
            'payment_type' => 'qris',
            'transaction_status' => 'settlement',
            'status_code' => '200',
            'currency' => 'IDR',
            'gross_amount' => '50000.00',
            'fraud_status' => 'accept',
        ]);

        $order->refresh();
        $payment->refresh();
        $attempt->refresh();

        // THEN: Pembayaran berhasil.
        $this->assertSame('paid', $order->status);
        $this->assertSame('paid', $payment->status);
        $this->assertSame('paid', $attempt->status);

        $this->get(route('ticket-payment.show', $order->code))
            ->assertOk()
            ->assertSee('Lunas')
            ->assertSee('Lihat E-Tiket');

        // WHEN: Wisatawan membuka halaman E-Tiket.
        $response = $this->get(
            route('ticket-payment.e-ticket-placeholder', $order->code)
        );

        // THEN: E-Tiket berhasil diterbitkan.
        $response->assertOk()
            ->assertSee('E-Tiket')
            ->assertSee('Nadia Putri')
            ->assertSee('Raka Pratama')
            ->assertSee('Dina Putri')
            ->assertSee('LUNAS');

        $this->assertSame(
            3,
            IssuedTicket::where('ticket_order_id', $order->id)->count()
        );
    }
}
