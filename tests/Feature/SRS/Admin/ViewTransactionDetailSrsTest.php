<?php

namespace Tests\Feature\SRS\Admin;

use App\Models\IssuedTicket;
use App\Models\TicketOrder;
use App\Models\TicketOrderItem;
use App\Models\TicketOrderVisitor;
use App\Models\TicketPayment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\Support\PostgresTicketTestCase;

class ViewTransactionDetailSrsTest extends PostgresTicketTestCase
{
    public function test_admin_can_view_transaction_detail_after_filtering_transactions(): void
    {
        $admin = $this->account('admin');

        $visitor = $this->account('wisatawan');

        $staff = $this->account('petugas');

        $this->actingAs($admin);

        $order = TicketOrder::create([
            'code' => (string) Str::uuid(),
            'transaction_number' => 'TRX-20261010-001',
            'user_id' => $visitor->id,
            'sale_channel' => 'online',
            'staff_user_id' => null,
            'visit_date' => '2026-10-10',
            'visitor_type' => 'domestik',
            'booker_name' => 'Nadia Putri',
            'booker_identity_number' => '3578124509010001',
            'booker_phone' => '081234567890',
            'booker_email' => 'nadia@example.com',
            'total' => 50000,
            'status' => 'paid',
        ]);

        $payment = TicketPayment::create([
            'code' => (string) Str::uuid(),
            'ticket_order_id' => $order->id,
            'method' => 'qris',
            'amount' => 50000,
            'status' => 'paid',
            'paid_at' => now(),
        ]);

        $item = TicketOrderItem::create([
            'ticket_order_id' => $order->id,
            'ticket_reference' => 'TIKET-REGULER',
            'ticket_name' => 'Tiket Masuk Reguler',
            'ticket_category' => 'reguler',
            'adult_quantity' => 1,
            'child_quantity' => 0,
            'adult_unit_price' => 50000,
            'child_unit_price' => 0,
            'subtotal' => 50000,
        ]);

        $ticketVisitor = TicketOrderVisitor::create([
            'ticket_order_item_id' => $item->id,
            'name' => 'Nadia Putri',
            'identity_number' => '3578124509010001',
            'age_category' => 'adult',
        ]);

        IssuedTicket::create([
            'ticket_order_id' => $order->id,
            'ticket_order_item_id' => $item->id,
            'ticket_order_visitor_id' => $ticketVisitor->id,
            'ticket_code' => (string) Str::uuid(),
            'qr_token' => Str::random(64),
            'status' => 'used',
            'used_at' => now(),
            'checked_in_by' => $staff->id,
        ]);

        $response = $this->get(route('admin.transaksi.index', [
            'visit_date' => '2026-10-10',
            'payment_status' => 'paid',
            'ticket_status' => 'sudah_checkin',
            'method' => 'qris',
        ]));

        $response->assertOk();
        $response->assertSee('TRX-20261010-001');
        $response->assertSee('Detail');

        $detailResponse = $this->get(
            route('admin.transaksi.show', $payment->id)
        );

        $detailResponse->assertOk();
        $detailResponse->assertSee('Detail Transaksi');
        $detailResponse->assertSee('TRX-20261010-001');
        $detailResponse->assertSee('Nadia Putri');
    }
}
