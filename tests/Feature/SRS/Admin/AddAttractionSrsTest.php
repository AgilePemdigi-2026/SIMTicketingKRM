<?php

namespace Tests\Feature\SRS\Admin;

use App\Models\Wahana;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Support\PostgresTicketTestCase;

class AddAttractionSrsTest extends PostgresTicketTestCase
{
    public function test_admin_can_add_a_new_attraction(): void
    {
        // Given: admin membuka halaman manajemen wahana
        $admin = $this->account('admin');
        $this->actingAs($admin);

        Storage::fake('public');

        $this->get(route('admin.wahana.index'))
            ->assertOk()
            ->assertSee('+ Tambah Wahana');

        // When: admin membuka form tambah wahana
        $this->get(route('admin.wahana.create'))
            ->assertOk()
            ->assertSee('Form Tambah Wahana')
            ->assertSee('Nama Wahana')
            ->assertSee('Deskripsi Wahana')
            ->assertSee('Foto Wahana')
            ->assertSee('Durasi')
            ->assertSee('Kapasitas')
            ->assertSee('Jam Buka')
            ->assertSee('Jam Tutup')
            ->assertSee('Status')
            ->assertSee('Simpan Wahana');

        // And: admin mengisi data wahana
        $payload = [
            'nama_wahana' => 'Perahu Mangrove',
            'deskripsi' => 'Wisata menyusuri kawasan mangrove',
            'durasi' => 1800,
            'kapasitas' => 10,
            'jam_buka' => '08:00',
            'jam_tutup' => '16:00',
            'status_aktif' => 1,
            'foto' => UploadedFile::fake()->image('perahu-mangrove.jpg'),
        ];

        // When: admin menyimpan wahana
        $this->post(route('admin.wahana.store'), $payload)
            ->assertRedirect(route('admin.wahana.index'));

        // Then: data wahana tersimpan di database
        $attraction = Wahana::query()
            ->where('nama_wahana', 'Perahu Mangrove')
            ->first();

        $this->assertNotNull($attraction);
        $this->assertSame(
            'Wisata menyusuri kawasan mangrove',
            $attraction->deskripsi
        );
        $this->assertEquals(1800, $attraction->durasi);
        $this->assertEquals(10, $attraction->kapasitas);
        $this->assertEquals(1, $attraction->status_aktif);
        $this->assertSame('08:00', substr($attraction->jam_buka, 0, 5));
        $this->assertSame('16:00', substr($attraction->jam_tutup, 0, 5));

        // And: foto berhasil diunggah
        $this->assertNotNull($attraction->foto);
        Storage::disk('public')->assertExists($attraction->foto);

        // And: admin melihat wahana baru pada daftar
        $this->get(route('admin.wahana.index'))
            ->assertOk()
            ->assertSee('Perahu Mangrove')
            ->assertSee('Aktif');
    }
}
