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

class RetryExpiredCounterQrisSrsTest extends PostgresTicketTestCase
{
    public function test_petugas_can_create_new_qr_after_first_qris_expires(): void
    {
        $staff = $this->account('petugas');
        $this->actingAs($staff);

        config([
            'midtrans.is_production' => false,
            'midtrans.server_key' => 'sandbox-server-key',
        ]);

        $this->app->instance(
            TicketQrisGateway::class,
            new class implements TicketQrisGateway {
                public int $calls = 0;

                public function createQris(string $referenceId, int $amount): array
                {
                    $this->calls++;

                    return [
                        'transaction_id' => 'MIDTRANS-QRIS-RETRY-' . $this->calls,
                        'status' => 'pending',
                        'qr_image_url' => 'https://example.test/qris-retry-' . $this->calls . '.png',
                        'qr_string' => 'QRIS-RETRY-' . $this->calls,
                        'expires_at' => now()->addMinutes(15)->toIso8601String(),
                    ];
                }
            }
        );

        $ticket = collect(app(TicketCatalogProvider::class)->activeTickets())
            ->first(function (array $item) {
                return $item['group'] === 'masuk'
                    && collect($item['rates'])->contains(
                        fn (array $rate) => $rate['visitor_type'] === 'domestik'
                    )
                    && $item['available_quota'] >= 3;
            });

        $this->assertNotNull($ticket);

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

        $this->post(route('petugas.loket.preview'), $payload)
            ->assertOk()
            ->assertSee('RINGKASAN TRANSAKSI');

        $checkout = $this->post(route('petugas.loket.checkout'), $payload);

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

        // Buat QR pertama.
        $this->post(route('petugas.loket.qris.create', $payment->id))
            ->assertRedirect(route('petugas.loket.qris.show', $payment->id));

        $firstAttempt = TicketPaymentGatewayAttempt::query()
            ->where('ticket_payment_id', $payment->id)
            ->latest('id')
            ->first();

        $this->assertNotNull($firstAttempt);
        $this->assertSame('pending', $firstAttempt->status);

        $this->get(route('petugas.loket.qris.show', $payment->id))
            ->assertOk()
            ->assertSee('Pembayaran QRIS')
            ->assertSee('Batas Waktu Pembayaran');

        // Simulasikan QR pertama kedaluwarsa.
        $firstAttempt->update([
            'status' => 'expired',
        ]);

        $this->get(route('petugas.loket.qris.show', $payment->id))
            ->assertOk()
            ->assertSee('Kedaluwarsa / Gagal')
            ->assertSee('QR Tidak Berlaku')
            ->assertSee('Buat QR Baru');

        // Petugas membuat QR baru.
        $this->post(route('petugas.loket.qris.create', $payment->id))
            ->assertRedirect(route('petugas.loket.qris.show', $payment->id));

        $secondAttempt = TicketPaymentGatewayAttempt::query()
            ->where('ticket_payment_id', $payment->id)
            ->latest('id')
            ->first();

        $this->assertNotNull($secondAttempt);
        $this->assertNotSame($firstAttempt->id, $secondAttempt->id);
        $this->assertNotSame($firstAttempt->reference_id, $secondAttempt->reference_id);
        $this->assertSame('pending', $secondAttempt->status);
        $this->assertSame('MIDTRANS-QRIS-RETRY-2', $secondAttempt->provider_payment_id);

        $this->get(route('petugas.loket.qris.show', $payment->id))
            ->assertOk()
            ->assertSee('QR Code pembayaran Midtrans transaksi loket')
            ->assertSee('Batas Waktu Pembayaran')
            ->assertSee('Menunggu Pembayaran');

        // Simulasikan pembayaran QR kedua berhasil di Midtrans.
        Http::fake([
            'https://api.sandbox.midtrans.com/v2/*' => Http::response([
                'order_id' => $secondAttempt->reference_id,
                'transaction_id' => $secondAttempt->provider_payment_id,
                'transaction_status' => 'settlement',
                'status_code' => '200',
                'gross_amount' => number_format((float) $payment->amount, 2, '.', ''),
                'payment_type' => 'qris',
                'currency' => 'IDR',
                'fraud_status' => 'accept',
            ], 200),
        ]);

        $this->post(route('petugas.loket.qris.sync', $payment->id))
            ->assertRedirect(route('petugas.loket.qris.show', $payment->id));

        $payment->refresh();
        $payment->load('order');
        $secondAttempt->refresh();

        $this->assertSame('paid', $payment->status);
        $this->assertSame('paid', $payment->order->status);
        $this->assertSame('paid', $secondAttempt->status);

        // Event setelah commit tidak otomatis menjalankan listener dalam test transaction.
        app(IssueTicketsAfterPayment::class)
            ->issueForOrder($payment->order->code);

        $this->get(route('petugas.loket.qris.show', $payment->id))
            ->assertOk()
            ->assertSee('Lunas')
            ->assertSee('Konfirmasi & Cetak Tiket');

        $this->get(route('petugas.loket.success', $payment->id))
            ->assertOk()
            ->assertSee('Transaksi Berhasil')
            ->assertSee('LUNAS');

        $print = $this->get(route('petugas.loket.print', $payment->id));

        $print->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertHeader('content-disposition');
    }
}
