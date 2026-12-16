<?php

namespace Tests\Feature\SRS\Admin;

use App\Models\Konten;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Support\PostgresTicketTestCase;

class UploadGalleryPhotoSrsTest extends PostgresTicketTestCase
{
    public function test_admin_can_upload_a_new_gallery_photo(): void
    {
        // Given: admin membuka halaman galeri
        $admin = $this->account('admin');
        $this->actingAs($admin);

        Storage::fake('public');

        $this->get(route('admin.konten-galeri.index'))
            ->assertOk()
            ->assertSee('Galeri Foto')
            ->assertSee('Upload Foto');

        // When: admin membuka form upload foto
        $this->get(route('admin.konten-galeri.create'))
            ->assertOk()
            ->assertSee('Tambah Foto Galeri')
            ->assertSee('Judul Foto')
            ->assertSee('Upload Foto')
            ->assertSee('Simpan Foto');

        // And: admin memilih foto untuk diunggah
        $payload = [
            'judul' => 'galeri-mangrove.jpg',
            'isi' => 'Dokumentasi galeri mangrove',
            'gambar' => UploadedFile::fake()->image(
                'galeri-mangrove.jpg'
            ),
            'status_publikasi' => 'published',
        ];

        // When: admin menyimpan foto galeri
        $this->post(route('admin.konten-galeri.store'), $payload)
            ->assertRedirect(route('admin.konten-galeri.index'));

        // Then: foto berhasil tersimpan di database
        $photo = Konten::query()
            ->where('jenis_konten', 'galeri')
            ->where('judul', 'galeri-mangrove.jpg')
            ->first();

        $this->assertNotNull($photo);

        $this->assertSame('galeri', $photo->jenis_konten);
        $this->assertSame('galeri-mangrove.jpg', $photo->judul);
        $this->assertSame('published', $photo->status_publikasi);
        $this->assertSame(
            'Dokumentasi galeri mangrove',
            $photo->isi
        );

        // And: file foto berhasil disimpan
        $this->assertNotNull($photo->gambar);

        Storage::disk('public')->assertExists($photo->gambar);

        // And: nama foto tampil pada halaman galeri
        $this->get(route('admin.konten-galeri.index'))
            ->assertOk()
            ->assertSee('galeri-mangrove.jpg')
            ->assertSee('Published');
    }
}
