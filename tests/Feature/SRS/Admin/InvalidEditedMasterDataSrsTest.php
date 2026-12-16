<?php

namespace Tests\Feature\SRS\Admin;

use App\Models\DaftarTiket;
use Tests\Support\PostgresTicketTestCase;

class InvalidEditedMasterDataSrsTest extends PostgresTicketTestCase
{
    public function test_admin_cannot_update_ticket_with_empty_adult_price(): void
    {
        // Given: admin memiliki tiket yang akan diedit
        $admin = $this->account('admin');
        $this->actingAs($admin);

        $ticket = DaftarTiket::create([
            'nama_tiket' => 'Tiket Masuk Reguler',
            'kategori_tiket' => 'Tiket Masuk',
            'kategori_wisatawan' => 'Domestik (WNI)',
            'harga_dewasa' => 50000,
            'harga_anak' => 25000,
            'kuota' => 100,
            'status_aktif' => 1,
            'ketentuan' => 'Tiket masuk reguler.',
            'id_wahana' => null,
        ]);

        $this->get(route('admin.daftar-tiket.edit', $ticket->id_tiket))
            ->assertOk()
            ->assertSee('Tiket Masuk Reguler')
            ->assertSee('Harga Dewasa');

        // When: admin mengosongkan harga dewasa
        $payload = [
            'nama_tiket' => $ticket->nama_tiket,
            'kategori_tiket' => $ticket->kategori_tiket,
            'kategori_wisatawan' => $ticket->kategori_wisatawan,
            'harga_dewasa' => '',
            'harga_anak' => $ticket->harga_anak,
            'kuota' => $ticket->kuota,
            'status_aktif' => $ticket->status_aktif,
            'ketentuan' => $ticket->ketentuan,
            'wahana_ids' => [],
        ];

        // Then: sistem menampilkan error pada harga dewasa
        $response = $this->from(
            route('admin.daftar-tiket.edit', $ticket->id_tiket)
        )->put(
            route('admin.daftar-tiket.update', $ticket->id_tiket),
            $payload
        );

        $response
            ->assertRedirect(route('admin.daftar-tiket.edit', $ticket->id_tiket))
            ->assertSessionHasErrors('harga_dewasa');

        // And: harga tiket sebelumnya tidak berubah
        $ticket->refresh();

        $this->assertEquals(50000, $ticket->harga_dewasa);
    }
}
