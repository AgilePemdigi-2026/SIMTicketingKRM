<?php

namespace Tests\Feature\SRS\Admin;

use App\Models\DaftarTiket;
use Tests\Support\PostgresTicketTestCase;

class AddTicketSrsTest extends PostgresTicketTestCase
{
    public function test_admin_can_add_a_new_ticket(): void
    {
        // Given: admin membuka halaman manajemen tiket
        $admin = $this->account('admin');
        $this->actingAs($admin);

        $this->get(route('admin.daftar-tiket.index'))
            ->assertOk()
            ->assertSee('+ Tambah Tiket');

        // When: admin membuka form tambah tiket
        $this->get(route('admin.daftar-tiket.create'))
            ->assertOk()
            ->assertSee('Form Tambah Tiket')
            ->assertSee('Nama Tiket')
            ->assertSee('Kategori Tiket')
            ->assertSee('Jenis Wisatawan')
            ->assertSee('Harga Dewasa')
            ->assertSee('Harga Anak')
            ->assertSee('Kuota')
            ->assertSee('Ketentuan')
            ->assertSee('Simpan Tiket');

        // And: admin mengisi data tiket baru
        $payload = [
            'nama_tiket' => 'Tiket Masuk Reguler',
            'kategori_tiket' => 'Tiket Masuk',
            'kategori_wisatawan' => 'Domestik (WNI)',
            'harga_dewasa' => 25000,
            'harga_anak' => 15000,
            'kuota' => 500,
            'ketentuan' => 'Berlaku untuk satu kali masuk',
            'status_aktif' => 1,
            'wahana_ids' => [],
        ];

        // When: admin menyimpan tiket
        $this->post(route('admin.daftar-tiket.store'), $payload)
            ->assertRedirect(route('admin.daftar-tiket.index'));

        // Then: tiket berhasil tersimpan di database
        $ticket = DaftarTiket::query()
            ->where('nama_tiket', 'Tiket Masuk Reguler')
            ->first();

        $this->assertNotNull($ticket);
        $this->assertSame('Tiket Masuk', $ticket->kategori_tiket);
        $this->assertSame('Domestik (WNI)', $ticket->kategori_wisatawan);
        $this->assertEquals(25000, $ticket->harga_dewasa);
        $this->assertEquals(15000, $ticket->harga_anak);
        $this->assertEquals(500, $ticket->kuota);
        $this->assertSame(
            'Berlaku untuk satu kali masuk',
            $ticket->ketentuan
        );
        $this->assertEquals(1, $ticket->status_aktif);

        // And: admin kembali ke daftar tiket dan melihat tiket baru
        $this->get(route('admin.daftar-tiket.index'))
            ->assertOk()
            ->assertSee('Tiket Masuk Reguler')
            ->assertSee('Aktif');
    }
}
