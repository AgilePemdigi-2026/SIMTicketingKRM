<?php

namespace Tests\Feature\SRS\Admin;

use Tests\Support\PostgresTicketTestCase;

class NoReportDataForSelectedPeriodSrsTest extends PostgresTicketTestCase
{
    public function test_admin_sees_empty_report_for_period_without_data(): void
    {
        $admin = $this->account('admin');

        $response = $this->actingAs($admin)
            ->get(route('admin.reports.index', [
                'period' => 'custom',
                'from' => '2020-01-01',
                'until' => '2020-01-02',
                'category' => 'ticket-sales',
            ]));

        $response->assertOk();

        $response->assertSeeText('Tidak ada data pada periode ini.');

        $response->assertSeeText('Catatan Perhitungan');

        $response->assertSeeText('2020-01-01');
        $response->assertSeeText('2020-01-02');
    }
}
