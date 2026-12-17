<?php

namespace Tests\Feature\SRS\Admin;

use Tests\Support\PostgresTicketTestCase;

class ViewReportForSelectedPeriodSrsTest extends PostgresTicketTestCase
{
    public function test_admin_can_view_report_for_selected_period(): void
    {
        $admin = $this->account('admin');

        $response = $this->actingAs($admin)
            ->get(route('admin.reports.index'));

        $response->assertOk();

        $response->assertSeeText('Laporan Penjualan Tiket');
        $response->assertSeeText('Laporan Pengunjung');
        $response->assertSeeText('Laporan Pendapatan');
        $response->assertSeeText('Laporan Transaksi Cash');
        $response->assertSeeText('Laporan Transaksi QRIS');
        $response->assertSeeText('Laporan Reservasi');
        $response->assertSeeText('Laporan Penjualan Tiket Wahana');
        $response->assertSeeText('Laporan Check-in');
        $response->assertSeeText('Laporan Pembatalan');

        $response = $this->actingAs($admin)
            ->get(route('admin.reports.index', [
                'period' => 'custom',
                'from' => '2026-10-01',
                'until' => '2026-10-31',
            ]));

        $response->assertOk();

        $response->assertSee('value="2026-10-01"', false);
        $response->assertSee('value="2026-10-31"', false);
    }
}
