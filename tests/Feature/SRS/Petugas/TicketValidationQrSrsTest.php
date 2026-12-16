<?php

namespace Tests\Feature\SRS\Petugas;

use App\Models\TicketOrder;
use App\Models\TicketPayment;
use App\Models\IssuedTicket;
use App\Listeners\IssueTicketsAfterPayment;
use Carbon\Carbon;
use Tests\Support\PostgresTicketTestCase;

class TicketValidationQrSrsTest extends PostgresTicketTestCase
{
    public function test_staff_can_validate_ticket_using_qr_code(): void
    {
        // Given: tanggal kunjungan adalah hari ini.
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

        // Pilih pembayaran Cash.
        $this->post(
            route('ticket-payment.select', $order->code),
            ['method' => 'cash']
        )->assertRedirect(
            route('ticket-payment.show', $order->code)
        );

        $payment = TicketPayment::query()
            ->where('ticket_order_id', $order->id)
            ->firstOrFail();

        // Given: pembayaran dikonfirmasi petugas.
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

        // Terbitkan E-Tiket setelah pembayaran lunas.
        app(IssueTicketsAfterPayment::class)
            ->issueForOrder($order->code);

        $ticket = IssuedTicket::query()
            ->where('ticket_order_id', $order->id)
            ->firstOrFail();

        $this->assertNotEmpty($ticket->qr_token);
        $this->assertSame('active', $ticket->status);

        // When: petugas membuka halaman scan.
        $this->get(route('petugas.validasi-tiket.index'))
            ->assertOk()
            ->assertSee('Scan & Validasi Tiket');

        // When: petugas memindai QR Code.
        $this->post(
            route('petugas.validasi-tiket.verify'),
            ['qr_token' => $ticket->qr_token]
        )
            ->assertOk()
            ->assertSee('INFORMASI TIKET')
            ->assertSee('Nadia Putri')
            ->assertSee($order->code)
            ->assertSee('VALID')
            ->assertSee('Tiket valid?')
            ->assertSee('Pembayaran sudah lunas?')
            ->assertSee('Tanggal kunjungan sesuai hari ini?')
            ->assertSee('Tiket belum pernah dipakai?')
            ->assertSee('Konfirmasi Check-In');

        // When: petugas mengonfirmasi check-in.
        $this->post(
            route('petugas.validasi-tiket.check-in'),
            ['qr_token' => $ticket->qr_token]
        )->assertRedirect(
            route('petugas.validasi-tiket.index')
        );

        $ticket->refresh();

        // Then: tiket telah digunakan.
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
