<?php

namespace Tests\Feature\SRS\Admin;

use App\Models\Konten;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Support\PostgresTicketTestCase;

class AddArticleSrsTest extends PostgresTicketTestCase
{
    public function test_admin_can_add_and_publish_a_new_article(): void
    {
        // Given: admin membuka halaman manajemen berita dan artikel
        $admin = $this->account('admin');
        $admin->name = 'Admin';
        $admin->save();

        $this->actingAs($admin);

        Storage::fake('public');

        $this->get(route('admin.konten-berita.index'))
            ->assertOk()
            ->assertSee('Berita & Artikel')
            ->assertSee('Tambah Artikel');

        // When: admin membuka form tambah artikel
        $this->get(route('admin.konten-berita.create'))
            ->assertOk()
            ->assertSee('Tambah Berita & Artikel')
            ->assertSee('Judul Artikel')
            ->assertSee('Kategori Artikel')
            ->assertSee('Isi Artikel')
            ->assertSee('Gambar / Thumbnail')
            ->assertSee('Status Artikel')
            ->assertSee('Simpan Artikel');

        // And: admin mengisi data artikel
        $payload = [
            'judul' => 'Festival Mangrove 2026',
            'kategori' => 'Event',
            'isi' => 'Festival Mangrove diselenggarakan pada Oktober 2026',
            'gambar' => UploadedFile::fake()->image(
                'festival-mangrove.jpg'
            ),
            'status_publikasi' => 'published',
        ];

        // When: admin menyimpan dan mempublikasikan artikel
        $this->post(route('admin.konten-berita.store'), $payload)
            ->assertRedirect(route('admin.konten-berita.index'));

        // Then: artikel berhasil tersimpan
        $article = Konten::query()
            ->where('judul', 'Festival Mangrove 2026')
            ->first();

        $this->assertNotNull($article);

        $this->assertSame('berita', $article->jenis_konten);
        $this->assertSame('Festival Mangrove 2026', $article->judul);
        $this->assertSame('Event', $article->kategori);
        $this->assertSame(
            'Festival Mangrove diselenggarakan pada Oktober 2026',
            $article->isi
        );
        $this->assertSame('Admin', $article->penulis);
        $this->assertSame('published', $article->status_publikasi);

        $this->assertNotNull($article->waktu_publikasi);

        // And: thumbnail berhasil diunggah
        $this->assertNotNull($article->gambar);

        Storage::disk('public')->assertExists($article->gambar);

        // And: artikel tampil pada halaman daftar
        $this->get(route('admin.konten-berita.index'))
            ->assertOk()
            ->assertSee('Festival Mangrove 2026')
            ->assertSee('Published')
            ->assertSee('Admin');
    }
}
