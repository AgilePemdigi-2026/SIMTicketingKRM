<?php

namespace Tests\Feature\SRS\Admin;

use App\Models\AuditLog;
use Tests\Support\PostgresTicketTestCase;

class FilterExportAuditLogsSrsTest extends PostgresTicketTestCase
{
    public function test_admin_can_filter_and_export_audit_logs(): void
    {
        // Given: admin is logged in
        $admin = $this->account('admin');
        $this->actingAs($admin);

        // Create matching audit logs
        AuditLog::create([
            'user_id' => $admin->id,
            'actor_name' => $admin->name,
            'actor_role' => 'admin',
            'module' => 'Autentikasi',
            'action' => 'login',
            'description' => 'Admin berhasil login ke sistem.',
            'created_at' => '2026-10-01 03:00:00+00',
        ]);

        AuditLog::create([
            'user_id' => $admin->id,
            'actor_name' => $admin->name,
            'actor_role' => 'admin',
            'module' => 'Autentikasi',
            'action' => 'login',
            'description' => 'Admin login kembali ke sistem.',
            'created_at' => '2026-10-04 05:00:00+00',
        ]);

        // Create a log outside the selected date range
        AuditLog::create([
            'user_id' => $admin->id,
            'actor_name' => $admin->name,
            'actor_role' => 'admin',
            'module' => 'Autentikasi',
            'action' => 'login',
            'description' => 'Login di luar rentang tanggal.',
            'created_at' => '2026-10-05 03:00:00+00',
        ]);

        // Create a log with a different module
        AuditLog::create([
            'user_id' => $admin->id,
            'actor_name' => $admin->name,
            'actor_role' => 'admin',
            'module' => 'Pembayaran',
            'action' => 'login',
            'description' => 'Login dengan modul berbeda.',
            'created_at' => '2026-10-02 03:00:00+00',
        ]);

        $indexUrl = route('admin.audit-log.index');

        // Given: admin opens the audit log page
        $this->get($indexUrl)
            ->assertOk()
            ->assertSee('Audit Log')
            ->assertSee('Cari Aktivitas')
            ->assertSee('Modul');

        // When: admin applies the filters
        $filters = [
            'search' => 'login',
            'module' => 'Autentikasi',
            'from' => '2026-10-01',
            'until' => '2026-10-04',
        ];

        // Then: only matching logs are displayed
        $this->get($indexUrl . '?' . http_build_query($filters))
            ->assertOk()
            ->assertSee('Admin berhasil login ke sistem.')
            ->assertSee('Admin login kembali ke sistem.')
            ->assertDontSee('Login di luar rentang tanggal.')
            ->assertDontSee('Login dengan modul berbeda.')
            ->assertSee('Autentikasi');

        // When: admin exports the filtered audit logs
        $response = $this->get(
            route('admin.audit-log.export', $filters)
        );

        // Then: export response contains the audit log data
        $response->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $content = $response->streamedContent();

        $this->assertStringContainsString('ID Audit Log', $content);
        $this->assertStringContainsString('Autentikasi', $content);
        $this->assertStringContainsString('login', $content);
        $this->assertStringContainsString(
            'Admin berhasil login ke sistem.',
            $content
        );
        $this->assertStringContainsString(
            'Admin login kembali ke sistem.',
            $content
        );

        $this->assertStringNotContainsString(
            'Login di luar rentang tanggal.',
            $content
        );

        $this->assertStringNotContainsString(
            'Login dengan modul berbeda.',
            $content
        );
    }
}
