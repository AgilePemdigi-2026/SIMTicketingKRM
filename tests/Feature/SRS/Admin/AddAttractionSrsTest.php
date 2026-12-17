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
            ->assertSee('Harga (Rp)')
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
            'harga' => 20000,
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
        $this->assertSame(20000, $attraction->harga);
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
            ->assertSee('Rp 20.000')
            ->assertSee('Aktif');
    }

    public function test_admin_can_edit_attraction_price(): void
    {
        $this->actingAs($this->account('admin'));

        $attraction = Wahana::create([
            'nama_wahana' => 'Wahana Tes Harga',
            'harga' => 15000,
            'durasi' => 1800,
            'jam_buka' => '08:00',
            'jam_tutup' => '16:00',
            'kapasitas' => 10,
            'status_aktif' => 1,
        ]);

        $this->get(route('admin.wahana.edit', $attraction))
            ->assertOk()
            ->assertSee('Harga (Rp)')
            ->assertSee('value="15000"', false);

        $payload = [
            'nama_wahana' => $attraction->nama_wahana,
            'harga' => 30000,
            'durasi' => 1800,
            'jam_buka' => '08:00',
            'jam_tutup' => '16:00',
            'kapasitas' => 10,
            'status_aktif' => 1,
        ];

        $this->put(route('admin.wahana.update', $attraction), $payload)
            ->assertRedirect(route('admin.wahana.index'));

        $this->assertSame(30000, $attraction->refresh()->harga);

        $this->get(route('admin.wahana.index'))
            ->assertOk()
            ->assertSee('Rp 30.000');

        // Zero is allowed by the migration and represents a zero tariff.
        $payload['harga'] = 0;
        $this->put(route('admin.wahana.update', $attraction), $payload)
            ->assertRedirect(route('admin.wahana.index'));

        $this->assertSame(0, $attraction->refresh()->harga);
    }

    public function test_admin_cannot_save_an_invalid_attraction_price(): void
    {
        $this->actingAs($this->account('admin'));

        $payload = [
            'nama_wahana' => 'Wahana Harga Tidak Valid',
            'durasi' => 1800,
            'jam_buka' => '08:00',
            'jam_tutup' => '16:00',
            'kapasitas' => 10,
            'status_aktif' => 1,
        ];

        foreach ([null, -1, '20000.50', 'abc', 10000000000] as $invalidPrice) {
            $this->post(route('admin.wahana.store'), [
                ...$payload,
                'harga' => $invalidPrice,
            ])->assertSessionHasErrors('harga');
        }

        $this->assertFalse(Wahana::where('nama_wahana', $payload['nama_wahana'])->exists());

        $attraction = Wahana::create([...$payload, 'harga' => 20000]);
        $this->put(route('admin.wahana.update', $attraction), [
            ...$payload,
            'harga' => -1,
        ])->assertSessionHasErrors('harga');

        $this->assertSame(20000, $attraction->refresh()->harga);
    }

}
