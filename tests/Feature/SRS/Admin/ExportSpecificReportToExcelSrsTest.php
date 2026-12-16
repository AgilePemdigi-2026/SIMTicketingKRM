<?php

namespace Tests\Feature\SRS\Admin;

use Tests\Support\PostgresTicketTestCase;

class ExportSpecificReportToExcelSrsTest extends PostgresTicketTestCase
{
    public function test_admin_can_export_a_specific_report_to_excel(): void
    {
        $admin = $this->account('admin');

        $response = $this->actingAs($admin)
            ->get(route('admin.reports.export.excel', [
                'period' => 'custom',
                'from' => '2026-10-01',
                'until' => '2026-10-31',
                'category' => 'ticket-sales',
            ]));

        $response->assertOk();

        $response->assertHeader(
            'Content-Type',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
        );

        $response->assertHeader('content-disposition');

        $this->assertStringContainsString(
            '.xlsx',
            $response->headers->get('content-disposition')
        );
    }
}
