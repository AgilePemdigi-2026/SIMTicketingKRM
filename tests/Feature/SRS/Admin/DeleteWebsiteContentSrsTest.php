<?php

namespace Tests\Feature\SRS\Admin;

use App\Models\Konten;
use Illuminate\Support\Facades\Storage;
use Tests\Support\PostgresTicketTestCase;

class DeleteWebsiteContentSrsTest extends PostgresTicketTestCase
{
    public function test_admin_can_permanently_delete_an_article(): void
    {
        // Given: admin memiliki artikel Festival Mangrove 2026
        $admin = $this->account('admin');
        $this->actingAs($admin);

        Storage::fake('public');

        $article = Konten::create([
            'id_pengguna' => $admin->id,
            'jenis_konten' => 'berita',
            'judul' => 'Festival Mangrove 2026',
            'kategori' => 'Event',
            'isi' => 'Informasi Festival Mangrove 2026.',
            'penulis' => $admin->name,
            'status_publikasi' => 'published',
            'waktu_publikasi' => now(),
        ]);

        $imagePath = 'konten/berita/festival-mangrove.jpg';

        Storage::disk('public')->put($imagePath, 'fake image content');

        $article->update([
            'gambar' => $imagePath,
        ]);

        // Given: admin membuka halaman daftar artikel
        $this->get(route('admin.konten-berita.index'))
            ->assertOk()
            ->assertSee('Festival Mangrove 2026')
            ->assertSee('Hapus');

        // When: admin mengonfirmasi penghapusan artikel
        $this->delete(
            route('admin.konten-berita.destroy', $article->id_konten)
        )
            ->assertRedirect(route('admin.konten-berita.index'));

        // Then: artikel berhasil dihapus dari database
        $this->assertDatabaseMissing('konten', [
            'id_konten' => $article->id_konten,
        ]);

        // And: gambar artikel juga dihapus dari storage
        Storage::disk('public')->assertMissing($imagePath);

        // And: artikel tidak lagi tampil pada halaman daftar
        $this->get(route('admin.konten-berita.index'))
            ->assertOk()
            ->assertDontSee('Festival Mangrove 2026');
    }
}
