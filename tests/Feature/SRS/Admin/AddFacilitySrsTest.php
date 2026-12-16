<?php

namespace Tests\Feature\SRS\Admin;

use App\Models\Fasilitas;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Support\PostgresTicketTestCase;

class AddFacilitySrsTest extends PostgresTicketTestCase
{
    public function test_admin_can_add_a_new_facility(): void
    {
        // Given: admin membuka halaman manajemen fasilitas
        $admin = $this->account('admin');
        $this->actingAs($admin);

        Storage::fake('public');

        $this->get(route('admin.fasilitas.index'))
            ->assertOk()
            ->assertSee('+ Tambah Fasilitas');

        // When: admin membuka form tambah fasilitas
        $this->get(route('admin.fasilitas.create'))
            ->assertOk()
            ->assertSee('Form Tambah Fasilitas')
            ->assertSee('Nama Fasilitas')
            ->assertSee('Deskripsi Fasilitas')
            ->assertSee('Foto Fasilitas')
            ->assertSee('Kapasitas Fasilitas')
            ->assertSee('Harga Sesi (Rp)')
            ->assertSee('Ketentuan Penggunaan')
            ->assertSee('Simpan Fasilitas');

        // And: admin mengisi data fasilitas
        $payload = [
            'nama_fasilitas' => 'Pendopo Utama',
            'deskripsi_fasilitas' => 'Pendopo untuk kegiatan pertemuan',
            'ketentuan_fasilitas' => 'Menjaga kebersihan fasilitas',
            'kapasitas_fasilitas' => 50,
            'status_fasilitas' => 1,
            'foto_fasilitas' => UploadedFile::fake()->image(
                'pendopo-utama.jpg'
            ),
            'sesi' => [
                [
                    'nama_sesi' => 'Sesi Operasional',
                    'jam_mulai' => '08:00',
                    'jam_selesai' => '17:00',
                    'durasi_menit' => 540,
                    'harga_sesi' => 500000,
                ],
            ],
        ];

        // When: admin menyimpan fasilitas
        $this->post(route('admin.fasilitas.store'), $payload)
            ->assertRedirect(route('admin.fasilitas.index'));

        // Then: data fasilitas tersimpan
        $facility = Fasilitas::query()
            ->with('sesiFasilitas')
            ->where('nama_fasilitas', 'Pendopo Utama')
            ->first();

        $this->assertNotNull($facility);

        $this->assertSame(
            'Pendopo untuk kegiatan pertemuan',
            $facility->deskripsi_fasilitas
        );

        $this->assertSame(
            'Menjaga kebersihan fasilitas',
            $facility->ketentuan_fasilitas
        );

        $this->assertEquals(50, $facility->kapasitas_fasilitas);
        $this->assertEquals(1, $facility->status_fasilitas);

        // And: foto berhasil diunggah
        $this->assertNotNull($facility->foto_fasilitas);

        Storage::disk('public')->assertExists(
            $facility->foto_fasilitas
        );

        // And: sesi dan harga sewa tersimpan
        $this->assertCount(1, $facility->sesiFasilitas);

        $session = $facility->sesiFasilitas->first();

        $this->assertSame('Sesi Operasional', $session->nama_sesi);
        $this->assertSame('08:00', substr((string) $session->jam_mulai, 0, 5));
        $this->assertSame('17:00', substr((string) $session->jam_selesai, 0, 5));
        $this->assertEquals(540, $session->durasi_menit);
        $this->assertEquals(500000, $session->harga_sesi);

        // And: fasilitas tampil pada daftar dengan status aktif
        $this->get(route('admin.fasilitas.index'))
            ->assertOk()
            ->assertSee('Pendopo Utama')
            ->assertSee('Aktif');
    }
}
