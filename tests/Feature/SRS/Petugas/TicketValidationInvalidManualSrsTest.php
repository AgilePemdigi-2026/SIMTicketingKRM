<?php

namespace Tests\Feature\SRS\Petugas;

use Tests\Support\PostgresTicketTestCase;

class TicketValidationInvalidManualSrsTest extends PostgresTicketTestCase
{
    public function test_ticket_validation_fails_for_invalid_manual_input(): void
    {
        // Given: petugas login.
        $staff = $this->account('petugas');
        $this->actingAs($staff);

        // Given: petugas membuka halaman validasi tiket.
        $this->get(route('petugas.validasi-tiket.index'))
            ->assertOk()
            ->assertSee('Scan & Validasi Tiket');

        // When: petugas mencari kode transaksi yang tidak valid.
        $this->get(route('petugas.validasi-tiket.index') . '?code=TRX-INVALID')
            ->assertOk()
            ->assertSee('Tiket tidak ditemukan')
            ->assertDontSee('INFORMASI TIKET')
            ->assertDontSee('Konfirmasi Check-In');

        // When: petugas menekan Reset.
        // Reset dilakukan dengan membuka halaman tanpa parameter pencarian.
        $this->get(route('petugas.validasi-tiket.index'))
            ->assertOk()
            ->assertDontSee('INFORMASI TIKET')
            ->assertDontSee('Tiket tidak ditemukan');
    }
}
