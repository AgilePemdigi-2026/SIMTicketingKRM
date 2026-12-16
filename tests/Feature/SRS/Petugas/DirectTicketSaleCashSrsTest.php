<?php

namespace Tests\Feature\SRS\Petugas;

use App\Contracts\TicketCatalogProvider;
use App\Models\TicketPayment;
use App\Listeners\IssueTicketsAfterPayment;
use Illuminate\Support\Str;
use Tests\Support\PostgresTicketTestCase;

class DirectTicketSaleCashSrsTest extends PostgresTicketTestCase
{
    public function test_petugas_can_complete_direct_ticket_sale_using_cash(): void
    {
        $staff = $this->account('petugas');
        $this->actingAs($staff);

        // Ambil tiket masuk domestik yang benar-benar aktif dari katalog.
        $ticket = collect(app(TicketCatalogProvider::class)->activeTickets())
            ->first(function (array $item) {
                return $item['group'] === 'masuk'
                    && collect($item['rates'])->contains(
                        fn (array $rate) => $rate['visitor_type'] === 'domestik'
                    )
                    && $item['available_quota'] >= 3;
            });

        $this->assertNotNull(
            $ticket,
            'Tidak ditemukan tiket masuk domestik aktif dengan kuota minimal 3.'
        );

        $checkoutToken = (string) Str::uuid();

        $payload = [
            'checkout_token' => $checkoutToken,
            'visitor_type' => 'domestik',
            'visit_date' => now('Asia/Jakarta')->addDays(3)->toDateString(),

            'booker' => [
                'name' => 'Nadia Putri',
                'identity_number' => '3578124509010001',
                'phone' => '081234567890',
                'email' => 'nadia@example.test',
            ],

            'booker_is_visitor' => '0',

            'items' => [
                [
                    'ticket_reference' => $ticket['reference'],
                    'adult_quantity' => 2,
                    'child_quantity' => 1,
                    'visitors' => [
                        [
                            'name' => 'Nadia Putri',
                            'identity_number' => '3578124509010002',
                            'age_category' => 'adult',
                        ],
                        [
                            'name' => 'Budi Putra',
                            'identity_number' => '3578124509010003',
                            'age_category' => 'adult',
                        ],
                        [
                            'name' => 'Siti Putri',
                            'identity_number' => '3578124509010004',
                            'age_category' => 'child',
                        ],
                    ],
                ],
            ],

            'payment_method' => 'cash',
        ];

        // Preview transaksi.
        $preview = $this->post(route('petugas.loket.preview'), $payload);

        $preview->assertOk()
            ->assertSee('RINGKASAN TRANSAKSI')
            ->assertSee('Total');

        // Proses transaksi Cash.
        $checkout = $this->post(route('petugas.loket.checkout'), $payload);

        $payment = TicketPayment::query()
            ->where('method', 'cash')
            ->whereHas('order', function ($query) use ($staff) {
                $query->where('sale_channel', 'counter')
                    ->where('staff_user_id', $staff->id);
            })
            ->latest('id')
            ->first();

        $this->assertNotNull($payment);

        $checkout->assertRedirect(
            route('petugas.loket.cash.show', $payment->id)
        );

        // Halaman penerimaan pembayaran tunai.
        $this->get(route('petugas.loket.cash.show', $payment->id))
            ->assertOk()
            ->assertSee('Terima Pembayaran Tunai');

        // Terima uang lebih Rp10.000 dari total pembayaran.
        $cashReceived = (int) $payment->amount + 10000;

        $confirmation = $this->post(
            route('ticket-payment.staff.confirm', $payment->id),
            [
                'cash_received_amount' => $cashReceived,
                'receipt_checked' => '1',
            ]
        );

        $confirmation->assertRedirect(
            route('petugas.loket.success', $payment->id)
        );

        // Pastikan pembayaran dan pesanan sudah lunas.
        $payment->refresh();
        $payment->load('order');

        $this->assertSame('paid', $payment->status);
        $this->assertSame('paid', $payment->order->status);
        // Simulasikan listener setelah transaksi database di-commit.
        app(IssueTicketsAfterPayment::class)
            ->issueForOrder($payment->order->code);
        $this->assertEquals(
            '10000.00',
            (string) $payment->cash_change_amount
        );

        // Halaman transaksi berhasil.
        $this->get(route('petugas.loket.success', $payment->id))
            ->assertOk()
            ->assertSee('Transaksi Berhasil')
            ->assertSee('LUNAS');

        // Cetak e-tiket.
        $print = $this->get(route('petugas.loket.print', $payment->id));

        $print->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }
}
