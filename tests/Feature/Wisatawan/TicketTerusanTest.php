<?php

namespace Tests\Feature\Wisatawan;

use App\Listeners\IssueTicketsAfterPayment;
use App\Models\DaftarTiket;
use App\Models\TicketOrder;
use App\Models\Wahana;
use Tests\Support\PostgresTicketTestCase;

class TicketTerusanTest extends PostgresTicketTestCase
{
    private function createRide(string $name, int $harga = 20000): Wahana
    {
        return Wahana::create([
            'nama_wahana' => $name,
            'harga' => $harga,
            'durasi' => 1800,
            'jam_buka' => '08:00',
            'jam_tutup' => '17:00',
            'kapasitas' => 20,
            'status_aktif' => 1,
        ]);
    }

    private function ticketData(string $category, array $rides = []): array
    {
        return [
            'nama_tiket' => 'Tiket Uji '.$category,
            'kategori_tiket' => $category,
            'kategori_wisatawan' => 'Domestik (WNI)',
            'harga_dewasa' => 50000,
            'harga_anak' => 35000,
            'kuota' => 10,
            'status_aktif' => 1,
            'wahana_ids' => $rides,
        ];
    }

    private function createPass(Wahana $first, Wahana $second): DaftarTiket
    {
        $payload = $this->ticketData('Tiket Terusan', [$first->id_wahana, $second->id_wahana]);
        $this->actingAs($this->account('admin'))
            ->post(route('admin.daftar-tiket.store'), $payload)
            ->assertRedirect(route('admin.daftar-tiket.index'))
            ->assertSessionHasNoErrors();

        return DaftarTiket::where('nama_tiket', $payload['nama_tiket'])->firstOrFail();
    }

    private function checkoutPayload(DaftarTiket $pass): array
    {
        $payload = $this->payload();
        $payload['visit_date'] = now('Asia/Jakarta')->toDateString();
        $payload['booker']['identity_number'] = '3578124509010001';
        $payload['items'][0]['ticket_reference'] = 'master:'.$pass->id_tiket;
        $payload['items'][0]['visitors'][0]['identity_number'] = '3578124509010002';
        $payload['items'][0]['visitors'][1]['identity_number'] = '3578124509010003';

        return $payload;
    }

    public function test_admin_enforces_category_and_wahana_relationships(): void
    {
        $first = $this->createRide('Sepeda Air Uji');
        $second = $this->createRide('Perahu Air Uji');
        $admin = $this->account('admin');
        $this->actingAs($admin)->get(route('admin.daftar-tiket.create'))
            ->assertOk()->assertSee('Tiket Terusan');

        $this->post(route('admin.daftar-tiket.store'), $this->ticketData('Tiket Masuk', [$first->id_wahana]))
            ->assertSessionHasErrors('wahana_ids');

        foreach (['Tiket Wahana', 'Tiket Terusan'] as $category) {
            $this->post(route('admin.daftar-tiket.store'), $this->ticketData($category))
                ->assertSessionHasErrors('wahana_ids');
        }

        $pass = $this->createPass($first, $second);
        $this->assertSame('Tiket Terusan', $pass->kategori_tiket);
        $this->assertEqualsCanonicalizing(
            [$first->id_wahana, $second->id_wahana],
            $pass->daftarWahana()->pluck('wahana.id_wahana')->all(),
        );
        $this->get(route('admin.daftar-tiket.edit', $pass))
            ->assertOk()->assertSee('Tiket Terusan')->assertSee('Sepeda Air Uji');

        $this->put(route('admin.daftar-tiket.update', $pass), $this->ticketData('Tiket Masuk'))
            ->assertRedirect(route('admin.daftar-tiket.index'));
        $this->assertNull($pass->fresh()->id_wahana);
        $this->assertSame(0, $pass->daftarWahana()->count());
    }

    public function test_wahana_detail_catalog_and_counter_separate_base_and_product_prices(): void
    {
        $first = $this->createRide('Sepeda Air Uji', 23000);
        $second = $this->createRide('Perahu Air Uji', 30000);
        $third = $this->createRide('Wahana Tidak Dijual Uji', 18000);
        $pass = $this->createPass($first, $second);
        $this->post(route('admin.daftar-tiket.store'), array_replace(
            $this->ticketData('Tiket Wahana', [$first->id_wahana]),
            ['nama_tiket' => 'Tiket Sepeda Air Uji', 'harga_dewasa' => 25000, 'harga_anak' => 20000],
        ))->assertRedirect(route('admin.daftar-tiket.index'));

        $this->actingAs($this->account())->get(route('wahana.show', $first->id_wahana))
            ->assertOk()->assertSee('Tarif Dasar Wahana')->assertSee('Rp 23.000')
            ->assertSee('Tiket Sepeda Air Uji')->assertSee('Rp 25.000')
            ->assertSee($pass->nama_tiket)->assertSee('Rp 50.000')
            ->assertSee('Perahu Air Uji')->assertSee('Termasuk akses masuk kawasan');

        // Tarif dasar bukan bukti bahwa produk tiket siap dijual.
        $this->get(route('wahana.show', $third->id_wahana))
            ->assertOk()->assertSee('Rp 18.000')->assertSee('Tiket Belum Tersedia');

        $catalog = $this->getJson(route('ticket-purchase.index'))->assertOk()->json('tickets');
        $soldPass = collect($catalog)->firstWhere('reference', 'master:'.$pass->id_tiket);
        $this->assertSame('terusan', $soldPass['group']);
        $this->assertTrue($soldPass['includes_entry']);
        $this->assertCount(2, $soldPass['wahana']);

        $rideOnly = collect($catalog)->firstWhere('name', 'Tiket Sepeda Air Uji');
        $this->assertSame('wahana', $rideOnly['group']);
        $this->assertFalse($rideOnly['includes_entry']);

        $this->get(route('ticket-purchase.index'))->assertOk()->assertSee('Tiket Terusan');
        $this->actingAs($this->account('petugas'))->get(route('petugas.loket.index'))
            ->assertOk()->assertSee('data-ticket-tab="terusan"', false)
            ->assertSee($pass->nama_tiket)->assertSee('Perahu Air Uji');

        $data = $this->checkoutPayload($pass);
        $data['payment_method'] = 'cash';
        $this->post(route('petugas.loket.preview'), $data)->assertOk();
        $this->post(route('petugas.loket.checkout'), $data)->assertRedirect();
        $order = TicketOrder::where('sale_channel', 'counter')->firstOrFail();
        $this->assertEquals('85000.00', $order->total);
        $this->assertTrue($order->items()->firstOrFail()->access_snapshot['includes_entry']);
    }

    public function test_checkout_saves_package_snapshot_and_rejects_inactive_or_insufficient_quota(): void
    {
        $first = $this->createRide('Sepeda Air Uji');
        $second = $this->createRide('Perahu Air Uji');
        $pass = $this->createPass($first, $second);
        $visitor = $this->account();
        $this->actingAs($visitor);
        $data = $this->checkoutPayload($pass);

        $this->postJson(route('ticket-purchase.preview'), $data)
            ->assertOk()->assertJsonPath('quote.total', '85000.00')
            ->assertJsonPath('quote.items.0.ticket_category', 'Tiket Terusan');

        $pass->update(['kuota' => 1]);
        $this->postJson(route('ticket-purchase.preview'), $data)
            ->assertUnprocessable()->assertJsonValidationErrors('items.0.ticket_reference');
        $pass->update(['kuota' => 10]);
        $second->update(['status_aktif' => 0]);
        $this->postJson(route('ticket-purchase.preview'), $data)
            ->assertUnprocessable()->assertJsonValidationErrors('items.0.ticket_reference');
        $catalog = $this->getJson(route('ticket-purchase.index'))->assertOk()->json('tickets');
        $this->assertFalse(collect($catalog)->contains('reference', 'master:'.$pass->id_tiket));
        $second->update(['status_aktif' => 1]);

        $this->postJson(route('ticket-purchase.store'), $data)->assertCreated()
            ->assertJsonPath('order.total', '85000.00');
        $order = TicketOrder::where('user_id', $visitor->id)->firstOrFail();
        $item = $order->items()->firstOrFail();
        $this->assertTrue($item->access_snapshot['includes_entry']);
        $this->assertEqualsCanonicalizing(
            [$first->id_wahana, $second->id_wahana],
            array_column($item->access_snapshot['wahana'], 'id'),
        );

        // Master berubah setelah checkout; nominal dan hak akses pesanan tidak ikut berubah.
        $second->update(['nama_wahana' => 'Nama Wahana Baru']);
        $pass->daftarWahana()->sync([$first->id_wahana]);
        $pass->update(['harga_dewasa' => 60000]);
        $this->assertStringContainsString('Perahu Air Uji', $item->fresh()->accessDescription());
        $this->assertSame('50000.00', $item->fresh()->adult_unit_price);

        $this->post(route('ticket-payment.select', $order->code), ['method' => 'cash'])
            ->assertRedirect(route('ticket-payment.show', $order->code));
        $payment = $order->payment()->firstOrFail();
        $staff = $this->account('petugas');
        $this->actingAs($staff)->post(route('ticket-payment.staff.confirm', $payment->id), [
            'booking_inline' => '1',
            'cash_received_amount' => 85000,
            'receipt_checked' => '1',
        ])->assertRedirect(route('ticket-payment.staff.booking-success', $payment->id));
        app(IssueTicketsAfterPayment::class)->issueForOrder($order->code);
        $ticket = $order->issuedTickets()->firstOrFail();

        $this->actingAs($visitor)->get(route('ticket-payment.e-ticket-placeholder', $order->code))
            ->assertOk()->assertSee('Masuk kawasan')->assertSee('Perahu Air Uji')
            ->assertDontSee('Nama Wahana Baru');

        $this->actingAs($staff)->post(route('petugas.validasi-tiket.verify'), ['qr_token' => $ticket->qr_token])
            ->assertOk()->assertSee('Hak Akses')->assertSee('Perahu Air Uji');
    }
}
