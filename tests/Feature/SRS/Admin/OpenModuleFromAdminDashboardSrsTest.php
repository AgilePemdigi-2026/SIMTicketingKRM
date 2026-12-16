<?php

namespace Tests\Feature\SRS\Admin;

use Tests\Support\PostgresTicketTestCase;

class OpenModuleFromAdminDashboardSrsTest extends PostgresTicketTestCase
{
    public function test_admin_can_open_transaction_management_from_dashboard(): void
    {
        // Given: admin is logged in
        $admin = $this->account('admin');
        $this->actingAs($admin);

        // Given: admin opens the dashboard
        $this->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('Statistik')
            ->assertSee('Grafik')
            ->assertSee('Manajemen Transaksi')
            ->assertSee('Laporan');

        // When: admin follows the Transaction Management link
        $response = $this->get(route('admin.transaksi.index'));

        // Then: admin should be on the transaction management page
        $response->assertOk();
        $this->assertSame(
            '/admin/transactions',
            parse_url(route('admin.transaksi.index'), PHP_URL_PATH)
        );

        $this->get('/admin/transactions')
            ->assertOk();
            }
}
