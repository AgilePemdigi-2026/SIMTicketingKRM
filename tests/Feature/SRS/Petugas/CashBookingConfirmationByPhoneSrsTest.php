<?php

namespace Tests\Feature\SRS\Petugas;

use App\Models\TicketOrder;
use App\Models\TicketPayment;
use App\Listeners\IssueTicketsAfterPayment;
use Tests\Support\PostgresTicketTestCase;

class CashBookingConfirmationByPhoneSrsTest extends PostgresTicketTestCase
{
    public function test_staff_can_confirm_online_cash_booking_payment(): void
    {
        // Given: wisatawan membuat pesanan tiket dengan pembayaran Cash.
        $visitor = $this->account('wisatawan');
        $this->actingAs($visitor);

        $payload = $this->payload();
        $payload['booker']['name'] = 'Nadia Putri';
        $payload['booker']['phone'] = '081234567890';
        $payload['booker']['identity_number'] = '3578124509010001';

        $payload['items'][0]['visitors'] = [
            [
                'name' => 'Nadia Putri',
                'identity_number' => '3578124509010002',
                'age_category' => 'adult',
            ],
        ];

        $payload['visit_date'] = now('Asia/Jakarta')
            ->addDays(3)
            ->toDateString();

        $payload['items'][0]['adult_quantity'] = 1;
        $payload['items'][0]['child_quantity'] = 0;

        $this->post(route('ticket-purchase.store'), $payload)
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

        // When: petugas mencari booking menggunakan kode Cash.
        $staff = $this->account('petugas');
        $staff->name = 'Dimas Saputra';
        $staff->save();
        $this->actingAs($staff);

        $cashCode = 'CASH-' . str_pad(
            (string) $order->id,
            4,
            '0',
            STR_PAD_LEFT
        );

        $this->get(route('ticket-payment.staff.index', [
            'q' => '081234567890',
            'by' => 'phone',
        ]))
            ->assertOk()
            ->assertSee('081234567890')
            ->assertSee('Menunggu Pembayaran');

        // When: petugas menerima uang dan mengonfirmasi pembayaran.
        $received = (int) round((float) $payment->amount) + 10000;

        $this->post(
            route('ticket-payment.staff.confirm', $payment->id),
            [
                'booking_inline' => '1',
                'cash_received_amount' => $received,
                'receipt_checked' => '1',
            ]
        )->assertRedirect(
            route('ticket-payment.staff.booking-success', $payment->id)
        );

        $payment->refresh();
        $order->refresh();

        // Then: pembayaran dan pesanan berstatus Lunas.
        $this->assertSame('paid', $payment->status);
        $this->assertSame('paid', $order->status);
        $this->assertSame($received, (int) $payment->cash_received_amount);
        $this->assertSame(
            $received - (int) round((float) $payment->amount),
            (int) $payment->cash_change_amount
        );

        // Event after-commit tidak berjalan otomatis dalam transaksi test.
        app(IssueTicketsAfterPayment::class)->issueForOrder($order->code);

        // Then: halaman transaksi berhasil dapat dibuka.
        $this->get(
            route('ticket-payment.staff.booking-success', $payment->id)
        )
            ->assertOk()
            ->assertSee('Pembayaran Dikonfirmasi')
            ->assertSee('LUNAS');

        // Then: E-Tiket asli berhasil dicetak.
        $this->assertDatabaseHas('issued_tickets', [
            'ticket_order_id' => $order->id,
        ]);

        $this->get(
            route('ticket-payment.staff.booking-print', $payment->id)
        )
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }
}
