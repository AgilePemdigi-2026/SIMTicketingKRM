<?php

namespace Tests\Feature\SRS\Admin;

use App\Models\User;
use Tests\Support\PostgresTicketTestCase;

class DeactivateReactivateUserAccountSrsTest extends PostgresTicketTestCase
{
    public function test_admin_can_deactivate_and_reactivate_a_user_account(): void
    {
        // Given: admin is logged in
        $admin = $this->account('admin');
        $this->actingAs($admin);

        // And: Dimas Saputra has an active account
        $user = $this->account('petugas');
        $user->update([
            'name' => 'Dimas Saputra',
            'is_active' => true,
        ]);

        $indexUrl = route('admin.pengguna.index', [
            'tab' => 'petugas',
        ]);

        $this->get($indexUrl)
            ->assertOk()
            ->assertSee('Dimas Saputra')
            ->assertSee('Aktif')
            ->assertSee('Nonaktifkan');

        // When: admin deactivates the account
        $response = $this->patch(
            route('admin.pengguna.update-status', $user->id)
        );

        $response->assertRedirect($indexUrl);

        // Then: account status becomes inactive
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Dimas Saputra',
            'is_active' => false,
        ]);

        $this->get($indexUrl)
            ->assertOk()
            ->assertSee('Dimas Saputra')
            ->assertSee('Nonaktif')
            ->assertSee('Aktifkan');

        // When: admin reactivates the account
        $response = $this->patch(
            route('admin.pengguna.update-status', $user->id)
        );

        $response->assertRedirect($indexUrl);

        // Then: account status becomes active again
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Dimas Saputra',
            'is_active' => true,
        ]);

        $this->get($indexUrl)
            ->assertOk()
            ->assertSee('Dimas Saputra')
            ->assertSee('Aktif')
            ->assertSee('Nonaktifkan');
    }
}
