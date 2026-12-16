<?php

namespace Tests\Feature\SRS\Petugas;

use Tests\Support\PostgresTicketTestCase;

class TransactionHistoryEmptyFilterSrsTest extends PostgresTicketTestCase
{
    public function test_staff_sees_empty_state_when_no_transactions_match_filters(): void
    {
        // Given: staff is logged in.
        $staff = $this->account('petugas');
        $this->actingAs($staff);

        // When: staff opens transaction history.
        $this->get(route('petugas.riwayat-transaksi.index'))
            ->assertOk()
            ->assertSee('Riwayat Transaksi');

        // When: staff applies custom date, QRIS, and paid filters.
        $response = $this->get(route('petugas.riwayat-transaksi.index', [
            'period' => 'custom',
            'from' => '2020-01-01',
            'until' => '2020-01-02',
            'method' => 'qris',
            'status' => 'paid',
        ]));

        // Then: no matching transactions are displayed.
        $response->assertOk()
            ->assertSee('Belum ada data transaksi.')
            ->assertDontSee('Detail');
    }
}
