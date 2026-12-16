<?php

namespace Tests\Feature\SRS\Admin;

use App\Models\DaftarTiket;
use Tests\Support\PostgresTicketTestCase;

class InvalidMasterDataSrsTest extends PostgresTicketTestCase
{
    public function test_admin_cannot_save_ticket_with_empty_adult_price(): void
    {
        // Given: admin membuka form tambah tiket
        $admin = $this->account('admin');
        $this->actingAs($admin);

        $this->get(route('admin.daftar-tiket.create'))
            ->assertOk()
            ->assertSee('Form Tambah Tiket');

        // And: admin mengisi form dengan Harga Dewasa kosong
        $payload = [
            'nama_tiket' => 'Tiket Masuk Reguler',
            'kategori_tiket' => 'Tiket Masuk',
            'kategori_wisatawan' => 'Domestik (WNI)',
            'harga_dewasa' => '',
            'harga_anak' => 15000,
            'kuota' => 500,
            'ketentuan' => 'Berlaku untuk satu kali masuk',
            'status_aktif' => 1,
        ];

        // When: admin menyimpan tiket
        $this->from(route('admin.daftar-tiket.create'))
            ->post(route('admin.daftar-tiket.store'), $payload)
            ->assertRedirect(route('admin.daftar-tiket.create'))
            ->assertSessionHasErrors('harga_dewasa');

        // Then: tiket tidak berhasil disimpan
        $this->assertDatabaseMissing('daftar_tiket', [
            'nama_tiket' => 'Tiket Masuk Reguler',
        ]);

        // And: admin tetap berada pada halaman form tambah tiket
        $this->get(route('admin.daftar-tiket.create'))
            ->assertOk()
            ->assertSee('Form Tambah Tiket');

        // And: tiket tidak muncul pada daftar tiket
        $this->get(route('admin.daftar-tiket.index'))
            ->assertOk()
            ->assertDontSee('Tiket Masuk Reguler');
    }
}
