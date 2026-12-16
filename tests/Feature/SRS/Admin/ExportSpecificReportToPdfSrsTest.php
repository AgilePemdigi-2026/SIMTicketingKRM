<?php

namespace Tests\Feature\SRS\Admin;

use Tests\Support\PostgresTicketTestCase;

class ExportSpecificReportToPdfSrsTest extends PostgresTicketTestCase
{
    public function test_admin_can_export_a_specific_report_to_pdf(): void
    {
        $admin = $this->account('admin');

        $response = $this->actingAs($admin)
            ->get(route('admin.reports.export.pdf', [
                'period' => 'custom',
                'from' => '2026-10-01',
                'until' => '2026-10-31',
                'category' => 'ticket-sales',
            ]));

        $response->assertOk();

        $response->assertHeader('Content-Type', 'application/pdf');

        $response->assertHeader('content-disposition');

        $this->assertStringContainsString(
            '.pdf',
            $response->headers->get('content-disposition')
        );

        $this->assertStringStartsWith(
            '%PDF-',
            $response->getContent()
        );
    }
}
