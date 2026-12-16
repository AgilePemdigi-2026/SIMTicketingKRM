<?php

namespace Tests\Feature\SRS\Wisatawan;

use App\Services\FacilityReservationService;
use Tests\Support\PostgresTicketTestCase;

class SelectedDateJustBecameFullSrsTest extends PostgresTicketTestCase
{
    public function test_selected_date_that_becomes_full_shows_no_remaining_capacity(): void
    {
        $user = $this->account();

        $tanggalPenuh = now('Asia/Jakarta')
            ->addDays(3)
            ->toDateString();

        $tanggalTersedia = now('Asia/Jakarta')
            ->addDays(4)
            ->toDateString();

        /*
         * GIVEN: Wisatawan membuka kalender ketersediaan.
         */
        $this->actingAs($user)
            ->get(route('wisatawan.reservasi.tanggal', [
                'fasilitas' => 2,
            ]))
            ->assertOk()
            ->assertSee('Pilih Tanggal & Waktu')
            ->assertSee('Pilih Waktu')
            ->assertSee('availabilityMessage');

        /*
         * GIVEN: Kapasitas Kolam Renang adalah 50 peserta.
         * Reservasi pertama menghabiskan seluruh kapasitas
         * pada tanggal yang dipilih.
         */
        app(FacilityReservationService::class)->create($user, [
            'id_fasilitas' => 2,
            'id_sesi' => 2,
            'tanggal' => $tanggalPenuh,
            'jumlah_peserta' => 50,
            'nama_pemesan' => 'Pemesan Tes',
            'nomor_identitas' => 'TES123456',
            'nomor_telepon' => '081234567890',
            'email' => 'pemesan@example.test',
            'keperluan' => 'Pengujian kapasitas penuh',
            'informasi_tambahan' => null,
        ]);

        /*
         * WHEN: Wisatawan memilih tanggal yang baru saja penuh.
         */
        $this->getJson(route('wisatawan.reservasi.availability', [
            'id_fasilitas' => 2,
            'id_sesi' => 2,
            'tanggal' => $tanggalPenuh,
        ]))
            ->assertOk()
            ->assertJsonPath('capacity', 50)
            ->assertJsonPath('reserved', 50)
            ->assertJsonPath('available', 0);

        /*
         * THEN: Tidak ada kapasitas tersisa pada tanggal tersebut.
         */

        /*
         * WHEN: Wisatawan memilih tanggal berikutnya.
         */
        $this->getJson(route('wisatawan.reservasi.availability', [
            'id_fasilitas' => 2,
            'id_sesi' => 2,
            'tanggal' => $tanggalTersedia,
        ]))
            ->assertOk()
            ->assertJsonPath('capacity', 50)
            ->assertJsonPath('reserved', 0)
            ->assertJsonPath('available', 50);
    }
}
