<?php

namespace Tests\Feature\SRS\Petugas;

use App\Contracts\TicketCatalogProvider;
use App\Contracts\TicketQrisGateway;
use App\Listeners\IssueTicketsAfterPayment;
use App\Models\TicketPayment;
use App\Models\TicketPaymentGatewayAttempt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\Support\PostgresTicketTestCase;

class DirectTicketSaleQrisSrsTest extends PostgresTicketTestCase
{
    public function test_petugas_can_complete_direct_ticket_sale_using_qris(): void
    {
        $staff = $this->account('petugas');
        $this->actingAs($staff);

        config([
            'midtrans.is_production' => false,
            'midtrans.server_key' => 'sandbox-server-key',
        ]);

        // Simulasikan gateway QRIS tanpa menghubungi Midtrans sungguhan.
        $this->app->instance(
            TicketQrisGateway::class,
            new class implements TicketQrisGateway {
                public function createQris(string $referenceId, int $amount): array
                {
                    return [
                        'transaction_id' => 'MIDTRANS-QRIS-TEST-001',
                        'status' => 'pending',
                        'qr_image_url' => 'https://example.test/qris-test.png',
                        'qr_string' => 'QRIS-TEST-STRING',
                        'expires_at' => now()->addMinutes(15)->toIso8601String(),
                    ];
                }
            }
        );

        // Ambil tiket masuk domestik yang aktif dari katalog.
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

        $payload = [
            'checkout_token' => (string) Str::uuid(),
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

            'payment_method' => 'qris',
        ];

        // Preview transaksi.
        $this->post(route('petugas.loket.preview'), $payload)
            ->assertOk()
            ->assertSee('RINGKASAN TRANSAKSI');

        // Proses transaksi QRIS.
        $checkout = $this->post(
            route('petugas.loket.checkout'),
            $payload
        );

        $payment = TicketPayment::query()
            ->where('method', 'qris')
            ->whereHas('order', function ($query) use ($staff) {
                $query->where('sale_channel', 'counter')
                    ->where('staff_user_id', $staff->id);
            })
            ->latest('id')
            ->first();

        $this->assertNotNull($payment);

        $checkout->assertRedirect(
            route('petugas.loket.qris.show', $payment->id)
        );

        // Buat QRIS melalui gateway palsu.
        $this->post(route('petugas.loket.qris.create', $payment->id))
            ->assertRedirect(
                route('petugas.loket.qris.show', $payment->id)
            );

        $attempt = TicketPaymentGatewayAttempt::query()
            ->where('ticket_payment_id', $payment->id)
            ->latest('id')
            ->first();

        $this->assertNotNull($attempt);
        $this->assertSame('pending', $attempt->status);
        $this->assertSame(
            'MIDTRANS-QRIS-TEST-001',
            $attempt->provider_payment_id
        );

        // Halaman pembayaran QRIS menampilkan QR dan batas waktu.
        $this->get(route('petugas.loket.qris.show', $payment->id))
            ->assertOk()
            ->assertSee('Pembayaran QRIS')
            ->assertSee('Batas Waktu Pembayaran')
            ->assertSee('QR Code pembayaran Midtrans transaksi loket')
            ->assertSee('Menunggu Pembayaran');

        // Simulasikan respons Midtrans bahwa pembayaran sudah settlement.
        Http::fake([
            'https://api.sandbox.midtrans.com/v2/*' => Http::response([
                'order_id' => $attempt->reference_id,
                'transaction_id' => $attempt->provider_payment_id,
                'transaction_status' => 'settlement',
                'status_code' => '200',
                'gross_amount' => number_format(
                    (float) $payment->amount,
                    2,
                    '.',
                    ''
                ),
                'payment_type' => 'qris',
                'currency' => 'IDR',
                'fraud_status' => 'accept',
            ], 200),
        ]);

        // Petugas refresh status pembayaran.
        $this->post(route('petugas.loket.qris.sync', $payment->id))
            ->assertRedirect(
                route('petugas.loket.qris.show', $payment->id)
            );

        $payment->refresh();
        $payment->load('order');

        $attempt->refresh();

        $this->assertSame('paid', $payment->status);
        $this->assertSame('paid', $payment->order->status);
        $this->assertSame('paid', $attempt->status);

        // Listener dijalankan eksplisit karena test memakai transaksi database.
        app(IssueTicketsAfterPayment::class)
            ->issueForOrder($payment->order->code);

        // Halaman QRIS setelah pembayaran diterima.
        $this->get(route('petugas.loket.qris.show', $payment->id))
            ->assertOk()
            ->assertSee('Lunas')
            ->assertSee('Konfirmasi & Cetak Tiket');

        // Konfirmasi dan cetak tiket.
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
