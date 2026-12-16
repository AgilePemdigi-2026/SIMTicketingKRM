<?php

namespace Tests\Feature\SRS\Petugas;

use App\Models\TicketOrder;
use App\Models\TicketPayment;
use App\Models\IssuedTicket;
use App\Listeners\IssueTicketsAfterPayment;
use Carbon\Carbon;
use Tests\Support\PostgresTicketTestCase;

class TicketValidationManualInputSrsTest extends PostgresTicketTestCase
{
    public function test_staff_can_validate_ticket_using_manual_input(): void
    {
        Carbon::setTestNow(
            Carbon::parse('2026-12-17 10:00:00', 'Asia/Jakarta')
        );

        // Given: wisatawan memiliki booking tiket.
        $visitor = $this->account('wisatawan');
        $visitor->name = 'Nadia Putri';
        $visitor->save();

        $this->actingAs($visitor);

        $payload = $this->payload();
        $payload['booker']['name'] = 'Nadia Putri';
        $payload['booker']['identity_number'] = '3578124509010001';

        $payload['items'][0]['visitors'] = [
            [
                'name' => 'Nadia Putri',
                'identity_number' => '3578124509010002',
                'age_category' => 'adult',
            ],
        ];

        $payload['visit_date'] = now('Asia/Jakarta')->toDateString();
        $payload['items'][0]['adult_quantity'] = 1;
        $payload['items'][0]['child_quantity'] = 0;

        $this->post(route('ticket-purchase.store'), $payload)
            ->assertSessionHasNoErrors();

        $order = TicketOrder::query()
            ->where('user_id', $visitor->id)
            ->latest('id')
            ->firstOrFail();

        // Given: pembayaran dilakukan menggunakan Cash.
        $this->post(
            route('ticket-payment.select', $order->code),
            ['method' => 'cash']
        )->assertRedirect(
            route('ticket-payment.show', $order->code)
        );

        $payment = TicketPayment::query()
            ->where('ticket_order_id', $order->id)
            ->firstOrFail();

        // Given: petugas mengonfirmasi pembayaran.
        $staff = $this->account('petugas');
        $staff->name = 'Dimas Saputra';
        $staff->save();

        $this->actingAs($staff);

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

        $this->assertSame('paid', $payment->status);
        $this->assertSame('paid', $order->status);

        // Terbitkan E-Tiket.
        app(IssueTicketsAfterPayment::class)
            ->issueForOrder($order->code);

        $ticket = IssuedTicket::query()
            ->where('ticket_order_id', $order->id)
            ->firstOrFail();

        $this->assertSame('active', $ticket->status);
        $this->assertNotEmpty($ticket->qr_token);

        // Given: petugas membuka halaman validasi tiket.
        $this->get(route('petugas.validasi-tiket.index'))
            ->assertOk()
            ->assertSee('Scan & Validasi Tiket');

        // When: petugas memasukkan kode booking secara manual.
        $response = $this->get(
            route('petugas.validasi-tiket.index', [
                'code' => $order->code,
            ])
        );

        // Then: informasi tiket ditampilkan.
        $response->assertOk()
            ->assertSee('INFORMASI TIKET')
            ->assertSee('Nadia Putri')
            ->assertSee($order->code)
            ->assertSee('VALID')
            ->assertSee('Tiket valid?')
            ->assertSee('Pembayaran sudah lunas?')
            ->assertSee('Tanggal kunjungan sesuai hari ini?')
            ->assertSee('Tiket belum pernah dipakai?')
            ->assertSee('Konfirmasi Check-In');

        // Pastikan empat indikator validasi ditampilkan sebagai centang.
        $this->assertSame(
            4,
            substr_count($response->getContent(), '✓')
        );

        // When: petugas mengonfirmasi check-in.
        $this->post(
            route('petugas.validasi-tiket.check-in'),
            ['qr_token' => $ticket->qr_token]
        )->assertRedirect(
            route('petugas.validasi-tiket.index')
        );

        $ticket->refresh();

        $this->assertSame('used', $ticket->status);
        $this->assertNotNull($ticket->used_at);
        $this->assertSame($staff->id, $ticket->checked_in_by);

        // Then: halaman check-in berhasil ditampilkan.
        $this->get(route('petugas.validasi-tiket.index'))
            ->assertOk()
            ->assertSee('Check-In Berhasil!')
            ->assertSee('SUDAH CHECK-IN')
            ->assertSee('Nadia Putri')
            ->assertSee($order->code)
            ->assertSee('Dimas Saputra')
            ->assertSee('Sudah Check-In');
    }
}
