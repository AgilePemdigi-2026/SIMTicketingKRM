<?php

namespace Tests\Feature\SRS\Admin;

use Tests\Support\PostgresTicketTestCase;

class ExportCompleteReportSummarySrsTest extends PostgresTicketTestCase
{
    public function test_admin_can_export_complete_report_summary_to_excel_and_pdf(): void
    {
        $admin = $this->account('admin');

        $filters = [
            'period' => 'custom',
            'from' => '2026-10-01',
            'until' => '2026-10-31',
        ];

        // Export complete report to Excel.
        $excelResponse = $this->actingAs($admin)
            ->get(route('admin.reports.export.excel', $filters));

        $excelResponse->assertOk();

        $excelResponse->assertHeader(
            'Content-Type',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
        );

        $this->assertStringContainsString(
            '.xlsx',
            $excelResponse->headers->get('content-disposition')
        );

        // Export complete report to PDF.
        $pdfResponse = $this->actingAs($admin)
            ->get(route('admin.reports.export.pdf', $filters));

        $pdfResponse->assertOk();

        $pdfResponse->assertHeader('Content-Type', 'application/pdf');

        $this->assertStringContainsString(
            '.pdf',
            $pdfResponse->headers->get('content-disposition')
        );

        $this->assertStringStartsWith(
            '%PDF-',
            $pdfResponse->getContent()
        );
    }
}
