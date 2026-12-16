<?php

namespace Tests\Feature\SRS\Wisatawan;

use App\Models\FacilityReservation;
use App\Models\FacilityReservationPayment;
use App\Models\FacilityReservationPaymentAttempt;
use App\Services\MidtransQrisGateway;
use Illuminate\Support\Facades\Http;
use Mockery;
use Tests\Support\PostgresTicketTestCase;

class ReservationPaymentExpiresSrsTest extends PostgresTicketTestCase
{
    private const SERVER_KEY = 'midtrans-test-reservasi';

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();

        config()->set('midtrans.is_production', false);
        config()->set('midtrans.server_key', self::SERVER_KEY);
        config()->set('midtrans.signature_key', null);
    }

    public function test_reservation_payment_expires_and_is_cancelled(): void
    {
        $user = $this->account();

        $tanggal = now('Asia/Jakarta')
            ->addDays(3)
            ->toDateString();

        /*
         * GIVEN: Wisatawan membuat reservasi.
         */
        $payload = [
            'id_fasilitas' => 2,
            'id_sesi' => 2,
            'tanggal' => $tanggal,
            'nama_pemesan' => 'Nadia Putri',
            'nomor_identitas' => '3578124509010001',
            'nomor_telepon' => '081234567890',
            'email' => 'nadia.putri@example.com',
            'keperluan' => 'Pertemuan komunitas',
            'jumlah_peserta' => 30,
            'informasi_tambahan' => null,
        ];

        $checkout = $this->actingAs($user)
            ->postJson(
                route('wisatawan.reservasi.checkout'),
                $payload
            )
            ->assertCreated()
            ->assertJsonPath(
                'reservation.administrative_status',
                'pending'
            );

        $code = $checkout->json('reservation.code');

        $reservation = FacilityReservation::query()
            ->where('code', $code)
            ->firstOrFail();

        /*
         * GIVEN: Wisatawan membuka halaman pembayaran.
         */
        $this->get(route('facility-reservation.payment.show', [
            'code' => $code,
        ]))
            ->assertOk()
            ->assertSee('Pembayaran QRIS')
            ->assertSee('Batas Waktu Pembayaran');

        /*
         * WHEN: Wisatawan membuat pembayaran QRIS.
         */
        $gateway = Mockery::mock(MidtransQrisGateway::class);

        $gateway->shouldReceive('createReservationQris')
            ->once()
            ->andReturn([
                'transaction_id' => 'MIDTRANS-SRS-EXPIRE-001',
                'status' => 'pending',
                'qr_image_url' => 'https://example.test/reservation-qr.png',
                'qr_string' => 'QR-RESERVATION-EXPIRE',
                'expires_at' => now('Asia/Jakarta')
                    ->addMinutes(15)
                    ->toIso8601String(),
            ]);

        $this->app->instance(MidtransQrisGateway::class, $gateway);

        $this->postJson(
            route('facility-reservation.payment.qris.create', [
                'code' => $code,
            ]),
            []
        )->assertOk();

        $payment = FacilityReservationPayment::query()
            ->where('facility_reservation_id', $reservation->getKey())
            ->firstOrFail();

        $attempt = FacilityReservationPaymentAttempt::query()
            ->where('facility_reservation_payment_id', $payment->id)
            ->firstOrFail();

        $this->assertSame('pending', $payment->status);
        $this->assertSame('pending', $attempt->status);

        /*
         * GIVEN: Batas waktu pembayaran QRIS sudah lewat.
         */
        $attempt->expires_at = now()->subHours(2);
        $attempt->save();

        $attempt = $attempt->fresh();

        $this->assertTrue(
            $attempt->expires_at->lt(now()),
            'Waktu kedaluwarsa attempt belum terbaca sebagai waktu lampau.'
        );
        $attempt->refresh();

        $this->assertNotNull($attempt->expires_at);

        $this->assertTrue(
            $attempt->expires_at->isPast(),
            'Waktu kedaluwarsa attempt belum terbaca sebagai waktu lampau.'
        );
        /*
         * WHEN: Midtrans mengembalikan status expire.
         * HTTP dipalsukan agar tidak menghubungi Midtrans asli.
         */
        Http::fake([
            'https://api.sandbox.midtrans.com/v2/*/status' =>
                Http::response([
                    'order_id' => (string) $attempt->reference_id,
                    'transaction_id' => 'MIDTRANS-SRS-EXPIRE-001',
                    'transaction_status' => 'expire',
                    'status_code' => '200',
                    'gross_amount' => (string) $payment->amount,
                    'payment_type' => 'qris',
                    'currency' => 'IDR',
                ], 200),
        ]);

        /*
         * WHEN: Wisatawan memuat ulang halaman pembayaran.
         */
        $response = $this->get(
            route('facility-reservation.payment.show', [
                'code' => $code,
            ])
        );

        /*
         * THEN: Wisatawan diarahkan ke halaman pembatalan.
         */
        $response->assertRedirect(
            route('facility-reservation.payment.cancelled', [
                'code' => $code,
            ])
        );

        /*
         * THEN: Status pembayaran dan reservasi diperbarui.
         */
        $this->assertSame(
            'expired',
            $attempt->fresh()->status
        );

        $this->assertSame(
            'pending',
            $payment->fresh()->status
        );

        $this->assertSame(
            'cancelled',
            $reservation->fresh()->administrative_status
        );

        $this->assertNotNull(
            $reservation->fresh()->capacity_hold_until
        );
        /*
         * THEN: Halaman pembatalan menampilkan informasi yang benar.
         */
        $this->get(
            route('facility-reservation.payment.cancelled', [
                'code' => $code,
            ])
        )
            ->assertOk()
            ->assertSee('Reservasi Dibatalkan')
            ->assertSee('Reservasi Ulang')
            ->assertSee($reservation->code);
    }
}
