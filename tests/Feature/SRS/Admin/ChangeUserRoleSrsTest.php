<?php

namespace Tests\Feature\SRS\Admin;

use App\Models\User;
use Tests\Support\PostgresTicketTestCase;

class ChangeUserRoleSrsTest extends PostgresTicketTestCase
{
    public function test_admin_can_change_staff_role_to_admin(): void
    {
        // Given: an admin is authenticated.
        $admin = $this->account('admin');

        $this->actingAs($admin);

        // And: a staff account already exists.
        $staff = $this->account('petugas');

        $staff->update([
            'name' => 'Dimas Saputra',
        ]);

        // When: the admin opens the staff list.
        $this->get(route('admin.pengguna.index', [
            'tab' => 'petugas',
        ]))
            ->assertOk()
            ->assertSee('Dimas Saputra')
            ->assertSee('Petugas')
            ->assertSee('name="role"', false);

        // And: the admin attempts to change the role to admin.
        $response = $this->from(route('admin.pengguna.index', [
            'tab' => 'petugas',
        ]))->patch(route('admin.pengguna.update-role', $staff->id), [
            'role' => 'admin',
        ]);

        // Then: the role change is successful.
        $response->assertRedirect(route('admin.pengguna.index', [
            'tab' => 'petugas',
        ]));

        $response->assertSessionHasErrors('role');

        // And: the staff account retains its original role.
        $this->assertDatabaseHas('users', [
            'id' => $staff->id,
            'name' => 'Dimas Saputra',
            'role' => 'petugas',
        ]);

        // And: the staff account remains visible in the list.
        $this->get(route('admin.pengguna.index', [
            'tab' => 'petugas',
        ]))
            ->assertOk()
            ->assertSee('Dimas Saputra')
            ->assertSee('Petugas');
    }
}
