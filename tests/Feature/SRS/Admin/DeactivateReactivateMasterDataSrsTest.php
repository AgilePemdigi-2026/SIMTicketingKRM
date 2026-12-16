<?php

namespace Tests\Feature\SRS\Admin;

use App\Models\Fasilitas;
use App\Models\SesiFasilitas;
use Tests\Support\PostgresTicketTestCase;

class DeactivateReactivateMasterDataSrsTest extends PostgresTicketTestCase
{
    public function test_admin_can_deactivate_and_reactivate_a_facility(): void
    {
        // Given: admin membuka halaman manajemen fasilitas
        $admin = $this->account('admin');
        $this->actingAs($admin);

        $facility = Fasilitas::create([
            'nama_fasilitas' => 'Pendopo Utama',
            'kapasitas_fasilitas' => 50,
            'status_fasilitas' => 1,
            'ketentuan_fasilitas' => 'Harap menjaga kebersihan.',
            'deskripsi_fasilitas' => 'Fasilitas pendopo utama.',
        ]);

        SesiFasilitas::create([
            'id_fasilitas' => $facility->id_fasilitas,
            'nama_sesi' => 'Sesi Pagi',
            'jam_mulai' => '08:00',
            'jam_selesai' => '09:00',
            'durasi_menit' => 60,
            'harga_sesi' => 50000,
            'status_aktif' => 1,
        ]);

        $facility->update([
            'status_fasilitas' => 1,
        ]);

        // Pastikan fasilitas memiliki sesi aktif agar bisa diaktifkan kembali
        SesiFasilitas::query()
            ->where('id_fasilitas', $facility->id_fasilitas)
            ->update([
                'status_aktif' => 1,
            ]);

        $this->get(route('admin.fasilitas.index'))
            ->assertOk()
            ->assertSee('Pendopo Utama')
            ->assertSee('Aktif');

        // When: admin menonaktifkan fasilitas
        $this->patch(
            route('admin.fasilitas.toggle-status', $facility->id_fasilitas)
        )
            ->assertRedirect(route('admin.fasilitas.index'));

        // Then: fasilitas berstatus nonaktif
        $facility->refresh();

        $this->assertSame(0, (int) $facility->status_fasilitas);

        $this->get(route('admin.fasilitas.index'))
            ->assertOk()
            ->assertSee('Pendopo Utama')
            ->assertSee('Nonaktif')
            ->assertSee('Aktifkan');

        // When: admin mengaktifkan kembali fasilitas
        $this->patch(
            route('admin.fasilitas.toggle-status', $facility->id_fasilitas)
        )
            ->assertRedirect(route('admin.fasilitas.index'));

        // Then: fasilitas kembali aktif
        $facility->refresh();

        $this->assertSame(1, (int) $facility->status_fasilitas);

        $this->get(route('admin.fasilitas.index'))
            ->assertOk()
            ->assertSee('Pendopo Utama')
            ->assertSee('Aktif');
    }
}
