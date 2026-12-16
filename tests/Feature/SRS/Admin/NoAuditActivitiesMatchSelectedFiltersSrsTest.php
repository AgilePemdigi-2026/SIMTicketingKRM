<?php

namespace Tests\Feature\SRS\Admin;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\PostgresTicketTestCase;

class NoAuditActivitiesMatchSelectedFiltersSrsTest extends PostgresTicketTestCase
{
    public function test_admin_sees_empty_state_when_no_audit_activities_match_selected_filters(): void
    {
        $admin = $this->account('admin');

        // Pastikan terdapat aktivitas autentikasi,
        // tetapi berada di luar rentang tanggal yang dipilih.
        AuditLog::create([
            'user_id' => $admin->id,
            'actor_name' => $admin->name,
            'actor_role' => 'admin',
            'module' => 'Autentikasi',
            'action' => 'login',
            'description' => 'Admin berhasil login.',
            'created_at' => now('UTC'),
        ]);

        $response = $this->actingAs($admin)
            ->get(route('admin.audit-log.index', [
                'search' => 'aktivitas-tidak-ada',
                'module' => 'Autentikasi',
                'from' => '2020-01-01',
                'until' => '2020-01-02',
            ]));

        $response->assertOk();

        $response->assertSee('Tidak ada aktivitas ditemukan.');

        $response->assertDontSee('Export Log');
    }
}
