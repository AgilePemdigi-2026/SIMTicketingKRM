<?php

namespace Tests\Feature\SRS\Admin;

use App\Models\InfoDestinasi;
use Tests\Support\PostgresTicketTestCase;

class EditDestinationInformationSrsTest extends PostgresTicketTestCase
{
    public function test_admin_can_edit_destination_information(): void
    {
        // Given: admin membuka halaman manajemen konten
        $admin = $this->account('admin');
        $this->actingAs($admin);

        $this->get(route('admin.dashboard'))
            ->assertOk();

        // And: admin membuka halaman Info Destinasi
        $this->get(route('admin.konten-destinasi.index'))
            ->assertOk()
            ->assertSee('Info Destinasi');

        // Pastikan tersedia data destinasi untuk diperbarui
        $destination = InfoDestinasi::query()
            ->orderBy('id_destinasi')
            ->first();

        if (! $destination) {
            $destination = InfoDestinasi::create([
                'nama_destinasi' => 'Kebun Raya Mangrove',
                'deskripsi_singkat' => 'Destinasi wisata mangrove.',
            ]);
        }

        // When: admin mengubah informasi destinasi
        $payload = [
            'nama_destinasi' => $destination->nama_destinasi,
            'deskripsi_lengkap' => 'Ekowisata mangrove dengan fasilitas edukasi dan rekreasi',
            'jam_buka' => '08:00',
            'jam_tutup' => '17:00',
        ];

        $this->put(route('admin.konten-destinasi.update'), $payload)
            ->assertRedirect(route('admin.konten-destinasi.index'));

        // Then: perubahan berhasil disimpan
        $destination->refresh();

        $this->assertSame(
            'Ekowisata mangrove dengan fasilitas edukasi dan rekreasi',
            $destination->deskripsi_lengkap
        );

        $this->assertSame('08:00', substr((string) $destination->jam_buka, 0, 5));
        $this->assertSame('17:00', substr((string) $destination->jam_tutup, 0, 5));

        // And: pesan sukses tampil
        $this->get(route('admin.konten-destinasi.index'))
            ->assertOk()
            ->assertSee('Informasi destinasi berhasil disimpan.')
            ->assertSee('Ekowisata mangrove dengan fasilitas edukasi dan rekreasi');
    }
}
