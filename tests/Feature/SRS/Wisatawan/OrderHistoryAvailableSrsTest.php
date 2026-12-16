<?php

namespace Tests\Feature\SRS\Wisatawan;

use App\Models\FacilityReservation;
use App\Models\FacilityReservationPayment;
use App\Models\IssuedTicket;
use App\Models\TicketOrder;
use App\Models\TicketOrderItem;
use App\Models\TicketOrderVisitor;
use App\Models\TicketPayment;
use Illuminate\Support\Str;
use Tests\Support\PostgresTicketTestCase;

class OrderHistoryAvailableSrsTest extends PostgresTicketTestCase
{
    public function test_wisatawan_can_view_ticket_and_reservation_history(): void
    {
        $user = $this->account('wisatawan');

        // Membuat pesanan tiket lunas.
        $order = TicketOrder::create([
            'code' => (string) Str::uuid(),
            'user_id' => $user->id,
            'sale_channel' => 'online',
            'visit_date' => now('Asia/Jakarta')->addDays(3)->toDateString(),
            'visitor_type' => 'domestik',
            'booker_name' => 'Nadia Putri',
            'booker_identity_number' => '3578124509010001',
            'booker_phone' => '081234567890',
            'booker_email' => 'nadia.putri@example.com',
            'total' => 50000,
            'status' => 'paid',
            'checkout_token' => (string) Str::uuid(),
            'checkout_fingerprint' => hash('sha256', Str::random(32)),
        ]);

        $item = TicketOrderItem::create([
            'ticket_order_id' => $order->id,
            'ticket_reference' => 'master:5',
            'ticket_name' => 'Tiket Dewasa',
            'ticket_category' => 'adult',
            'adult_quantity' => 1,
            'child_quantity' => 0,
            'adult_unit_price' => 50000,
            'child_unit_price' => 0,
            'subtotal' => 50000,
        ]);

        $visitor = TicketOrderVisitor::create([
            'ticket_order_item_id' => $item->id,
            'name' => 'Nadia Putri',
            'identity_number' => '3578124509010001',
            'age_category' => 'adult',
        ]);

        TicketPayment::create([
            'code' => (string) Str::uuid(),
            'ticket_order_id' => $order->id,
            'method' => 'qris',
            'amount' => 50000,
            'status' => 'paid',
            'paid_at' => now(),
        ]);

        IssuedTicket::create([
            'ticket_order_id' => $order->id,
            'ticket_order_item_id' => $item->id,
            'ticket_order_visitor_id' => $visitor->id,
            'ticket_code' => (string) Str::uuid(),
            'qr_token' => (string) Str::uuid(),
            'status' => 'active',
        ]);

        // Membuat reservasi fasilitas.
        $reservation = FacilityReservation::create([
            'code' => (string) Str::uuid(),
            'invoice_number' => 'INV-RSV-20261012-001',
            'user_id' => $user->id,
            'id_fasilitas' => 2,
            'id_sesi' => 2,
            'facility_name' => 'Kolam Renang',
            'session_name' => 'Pagi',
            'visit_date' => now('Asia/Jakarta')->addDays(5)->toDateString(),
            'start_time' => '10:00',
            'end_time' => '11:00',
            'duration_minutes' => 60,
            'participant_count' => 30,
            'customer_name' => 'Nadia Putri',
            'identity_number' => '3578124509010001',
            'phone' => '081234567890',
            'email' => 'nadia.putri@example.com',
            'purpose' => 'Pertemuan komunitas',
            'additional_information' => null,
            'unit_price' => 10000,
            'total_amount' => 300000,
            'administrative_status' => 'approved',
            'capacity_hold_until' => now()->addDay(),
        ]);

        FacilityReservationPayment::create([
            'facility_reservation_id' => $reservation->id,
            'method' => 'qris',
            'status' => 'paid',
            'amount' => 300000,
            'paid_at' => now(),
        ]);

        // Membuka halaman riwayat.
        $this->actingAs($user)
            ->get(route('ticket-purchase.orders'))
            ->assertOk()
            ->assertSee('Tiket')
            ->assertSee(
                'TRX-' . $order->created_at->format('Y') . '-'
                . str_pad((string) $order->id, 4, '0', STR_PAD_LEFT)
            )
            ->assertSee('Download E-Tiket');

        // Mengunduh E-Tiket.
        $this->get(route('ticket-payment.e-ticket.download', [
            'code' => $order->code,
        ]))->assertOk();

        // Mengakses invoice reservasi.
        $this->get(route('facility-reservation.payment.invoice', [
            'code' => $reservation->code,
        ]))->assertOk();

        // Mengunduh PDF invoice reservasi.
        $this->get(route('facility-reservation.payment.invoice.pdf', [
            'code' => $reservation->code,
        ]))->assertOk();
    }
}
