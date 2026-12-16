<?php

namespace Tests\Feature\SRS\Wisatawan;

use App\Models\FacilityReservation;
use App\Models\FacilityReservationPayment;
use App\Models\FacilityReservationPaymentAttempt;
use App\Services\MidtransQrisGateway;
use Illuminate\Support\Facades\Http;
use Mockery;
use Tests\Support\PostgresTicketTestCase;

class SuccessfulFacilityReservationSrsTest extends PostgresTicketTestCase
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

    public function test_wisatawan_can_complete_facility_reservation_with_qris_payment(): void
    {
        $user = $this->account();

        // Tanggal kunjungan harus selalu berada di masa depan.
        $tanggal = now('Asia/Jakarta')
            ->addDays(3)
            ->toDateString();

        /*
         * GIVEN: Wisatawan membuka daftar fasilitas.
         */
        $this->actingAs($user)
            ->get(route('wisatawan.reservasi.index'))
            ->assertOk()
            ->assertSee('Pilih Fasilitas')
            ->assertSee('Kolam Renang');

        /*
         * WHEN: Wisatawan memilih Kolam Renang.
         */
        $this->get(route('wisatawan.reservasi.tanggal', [
            'fasilitas' => 2,
        ]))
            ->assertOk()
            ->assertSee('Pilih Tanggal & Waktu')
            ->assertSee('10:00')
            ->assertSee('11:00');

        /*
         * THEN: Memastikan ketersediaan sesi.
         * Kapasitas Kolam Renang adalah 50 peserta.
         */
        $this->getJson(route('wisatawan.reservasi.availability', [
            'id_fasilitas' => 2,
            'id_sesi' => 2,
            'tanggal' => $tanggal,
        ]))
            ->assertOk()
            ->assertJsonPath('capacity', 50)
            ->assertJsonPath('reserved', 0)
            ->assertJsonPath('available', 50)
            ->assertJsonPath('unit_price', 10000);

        /*
         * WHEN: Wisatawan memilih tanggal dan sesi.
         */
        $this->get(route('wisatawan.reservasi.data', [
            'fasilitas' => 2,
            'tanggal' => $tanggal,
            'sesi' => 2,
        ]))
            ->assertOk()
            ->assertSee('Data Reservasi')
            ->assertSee('Kolam Renang');

        /*
         * WHEN: Wisatawan mengisi data reservasi.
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

        /*
         * THEN: Reservasi berhasil dibuat.
         */
        $checkout = $this->postJson(
            route('wisatawan.reservasi.checkout'),
            $payload
        )
            ->assertCreated()
            ->assertJsonPath('reservation.facility', 'Kolam Renang')
            ->assertJsonPath('reservation.session', 'Pagi')
            ->assertJsonPath('reservation.participants', 30)
            ->assertJsonPath('reservation.customer.name', 'Nadia Putri')
            ->assertJsonPath('reservation.purpose', 'Pertemuan komunitas')
            ->assertJsonPath('reservation.administrative_status', 'pending')
            ->assertJsonPath('reservation.unit_price', '10000.00')
            ->assertJsonPath('reservation.total_amount', '300000.00');

        $code = $checkout->json('reservation.code');

        $reservation = FacilityReservation::query()
            ->where('code', $code)
            ->firstOrFail();

        $this->assertDatabaseCount('facility_reservations', 1);

        /*
         * GIVEN: Wisatawan membuka halaman pembayaran.
         */
        $this->get(route('facility-reservation.payment.show', [
            'code' => $code,
        ]))
            ->assertOk()
            ->assertSee('Pembayaran QRIS')
            ->assertSee('Kolam Renang');

        /*
         * WHEN: Wisatawan membuat QRIS.
         * Midtrans digantikan mock agar tidak menghubungi server asli.
         */
        $gateway = Mockery::mock(MidtransQrisGateway::class);

        $gateway->shouldReceive('createReservationQris')
            ->once()
            ->withArgs(function ($referenceId, $amount) {
                return is_string($referenceId)
                    && $amount === 300000;
            })
            ->andReturn([
                'transaction_id' => 'MIDTRANS-SRS-RES-001',
                'status' => 'pending',
                'qr_image_url' => 'https://example.test/reservation-qr.png',
                'qr_string' => 'QR-RESERVATION-TEST',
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

        /*
         * THEN: Halaman menampilkan QRIS dan status menunggu pembayaran.
         */
        $this->get(route('facility-reservation.payment.show', [
            'code' => $code,
        ]))
            ->assertOk()
            ->assertSee('Pembayaran QRIS')
            ->assertSee('QRIS pembayaran reservasi')
            ->assertSee('Menunggu Pembayaran')
            ->assertSee('Copy QRIS URL');

        $payment = FacilityReservationPayment::query()
            ->where('facility_reservation_id', $reservation->getKey())
            ->firstOrFail();

        $attempt = FacilityReservationPaymentAttempt::query()
            ->where('facility_reservation_payment_id', $payment->id)
            ->firstOrFail();

        $this->assertSame('pending', $payment->status);
        $this->assertSame('pending', $attempt->status);

        /*
         * GIVEN: Midtrans menerima pembayaran QRIS.
         * WHEN: Midtrans mengirim webhook settlement.
         */
        $notification = [
            'order_id' => (string) $attempt->reference_id,
            'transaction_id' => (string) $attempt->provider_payment_id,
            'transaction_status' => 'settlement',
            'status_code' => '200',
            'gross_amount' => (string) $payment->amount,
            'payment_type' => 'qris',
            'currency' => 'IDR',
            'fraud_status' => 'accept',
        ];

        $notification['signature_key'] = hash(
            'sha512',
            $notification['order_id']
                . $notification['status_code']
                . $notification['gross_amount']
                . self::SERVER_KEY
        );

        $this->postJson(
            route('facility-reservation.midtrans.webhook'),
            $notification
        )->assertOk();

        /*
         * THEN: Pembayaran berubah menjadi Lunas.
         */
        $this->assertSame('paid', $payment->fresh()->status);
        $this->assertSame('paid', $attempt->fresh()->status);
        $this->assertNotNull($payment->fresh()->paid_at);

        /*
         * WHEN: Wisatawan memuat ulang halaman pembayaran.
         */
        $this->get(route('facility-reservation.payment.show', [
            'code' => $code,
        ]))
            ->assertOk()
            ->assertSee('Pembayaran QRIS')
            ->assertSee('Lunas')
            ->assertSee('Pembayaran Berhasil')
            ->assertSee('Pembayaran Selesai — Lihat Invoice');

        /*
         * WHEN: Wisatawan membuka invoice final.
         */
        $this->get(route('facility-reservation.payment.invoice', [
            'code' => $code,
        ]))
            ->assertOk()
            ->assertSee($reservation->invoice_number)
            ->assertSee('Kolam Renang')
            ->assertSee('Lunas');
    }
}
