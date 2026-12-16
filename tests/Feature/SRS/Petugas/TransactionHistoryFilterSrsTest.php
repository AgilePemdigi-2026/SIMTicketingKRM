<?php

namespace Tests\Feature\SRS\Petugas;

use App\Contracts\TicketQrisGateway;
use App\Models\TicketOrder;
use App\Models\TicketPayment;
use App\Services\TicketQrisWebhookService;
use Carbon\CarbonImmutable;
use Mockery;
use Tests\Support\PostgresTicketTestCase;

class TransactionHistoryFilterSrsTest extends PostgresTicketTestCase
{
    public function test_staff_can_filter_transaction_history_by_date_method_and_status(): void
    {
        // Given: staff is logged in.
        $staff = $this->account('petugas');

        // And: a visitor creates a QRIS transaction.
        $visitor = $this->account('wisatawan');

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

        $this->actingAs($visitor);

        $this->post(route('ticket-purchase.store'), $data)
            ->assertRedirect();

        $order = TicketOrder::query()
            ->where('user_id', $visitor->id)
            ->latest('id')
            ->firstOrFail();

        // When: visitor selects QRIS.
        $this->post(
            route('ticket-payment.select', $order->code),
            ['method' => 'qris']
        )->assertRedirect();

        // Given: QRIS gateway is simulated.
        $gateway = Mockery::mock(TicketQrisGateway::class);

        $gateway->shouldReceive('createQris')
            ->once()
            ->andReturn([
                'transaction_id' => 'QRIS-FILTER-TEST-001',
                'status' => 'pending',
                'qr_image_url' => 'https://example.test/qris.png',
                'qr_string' => 'QRIS-FILTER-TEST-STRING',
            ]);

        $this->app->instance(TicketQrisGateway::class, $gateway);

        // When: QRIS payment is created.
        $this->post(
            route('ticket-payment.qris.create', $order->code)
        )->assertRedirect();

        $payment = TicketPayment::query()
            ->where('ticket_order_id', $order->id)
            ->firstOrFail();

        $attempt = $payment->gatewayAttempts()
            ->latest('id')
            ->firstOrFail();

        // When: QRIS settlement webhook is received.
        app(TicketQrisWebhookService::class)->handle([
            'order_id' => $attempt->reference_id,
            'transaction_id' => 'QRIS-FILTER-TEST-001',
            'payment_type' => 'qris',
            'transaction_status' => 'settlement',
            'status_code' => '200',
            'currency' => 'IDR',
            'gross_amount' => '50000.00',
            'fraud_status' => 'accept',
        ]);

        $order->refresh();
        $payment->refresh();

        // Then: payment is successfully paid.
        $this->assertSame('paid', $order->status);
        $this->assertSame('paid', $payment->status);
        $this->assertSame('qris', $payment->method);

        // And: transaction timestamp is set to yesterday.
        $yesterday = CarbonImmutable::now('Asia/Jakarta')
            ->subDay()
            ->setTime(12, 0)
            ->utc();

        TicketOrder::query()
            ->whereKey($order->id)
            ->update([
                'created_at' => $yesterday,
                'updated_at' => $yesterday,
            ]);

        TicketPayment::query()
            ->whereKey($payment->id)
            ->update([
                'created_at' => $yesterday,
                'updated_at' => $yesterday,
            ]);

        // Given: staff opens transaction history.
        $this->actingAs($staff);

        $this->get(route('petugas.riwayat-transaksi.index'))
            ->assertOk()
            ->assertSee('Riwayat Transaksi');

        // When: staff filters yesterday, QRIS, and paid transactions.
        $this->get(route('petugas.riwayat-transaksi.index', [
            'period' => 'kemarin',
            'method' => 'qris',
            'status' => 'paid',
        ]))
            ->assertOk()
            ->assertSee('Riwayat Transaksi')
            ->assertSee('QRIS')
            ->assertSee('Lunas')
            ->assertSee('Nadia Putri')
            ->assertSee('Detail');

        // When: staff opens transaction detail.
        $this->get(
            route('petugas.riwayat-transaksi.show', $payment->id)
        )
            ->assertOk()
            ->assertSee('Detail Transaksi')
            ->assertSee('Nadia Putri');
    }
}
