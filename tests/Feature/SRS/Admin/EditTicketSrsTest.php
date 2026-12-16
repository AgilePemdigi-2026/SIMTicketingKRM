<?php

namespace Tests\Feature\SRS\Admin;

use App\Models\DaftarTiket;
use Tests\Support\PostgresTicketTestCase;

class EditTicketSrsTest extends PostgresTicketTestCase
{
    public function test_admin_can_edit_an_existing_ticket(): void
    {
        // Given: admin memiliki tiket yang sudah terdaftar
        $admin = $this->account('admin');
        $this->actingAs($admin);

        $ticket = DaftarTiket::create([
            'nama_tiket' => 'Tiket Masuk Reguler',
            'kategori_tiket' => 'Tiket Masuk',
            'kategori_wisatawan' => 'Domestik (WNI)',
            'harga_dewasa' => 25000,
            'harga_anak' => 15000,
            'kuota' => 500,
            'ketentuan' => 'Berlaku untuk satu kali masuk',
            'status_aktif' => 1,
        ]);

        $this->get(route('admin.daftar-tiket.index'))
            ->assertOk()
            ->assertSee('Tiket Masuk Reguler');

        // When: admin membuka halaman edit tiket
        $this->get(route('admin.daftar-tiket.edit', $ticket->id_tiket))
            ->assertOk()
            ->assertSee('Tiket Masuk Reguler')
            ->assertSee('value="25000.00"', false)
            ->assertSee('value="500"', false);

        // And: admin mengubah harga dewasa dan kuota
        $payload = [
            'nama_tiket' => 'Tiket Masuk Reguler',
            'kategori_tiket' => 'Tiket Masuk',
            'kategori_wisatawan' => 'Domestik (WNI)',
            'harga_dewasa' => 30000,
            'harga_anak' => 15000,
            'kuota' => 600,
            'ketentuan' => 'Berlaku untuk satu kali masuk',
            'status_aktif' => 1,
        ];

        // When: admin menyimpan perubahan
        $this->put(
            route('admin.daftar-tiket.update', $ticket->id_tiket),
            $payload
        )->assertRedirect(route('admin.daftar-tiket.index'));

        // Then: perubahan berhasil tersimpan
        $ticket->refresh();

        $this->assertEquals(30000, $ticket->harga_dewasa);
        $this->assertEquals(600, $ticket->kuota);

        // And: perubahan tampil pada halaman daftar tiket
        $this->get(route('admin.daftar-tiket.index'))
            ->assertOk()
            ->assertSee('Tiket Masuk Reguler')
            ->assertSee('Rp 30.000')
            ->assertSee('600');
    }
}
