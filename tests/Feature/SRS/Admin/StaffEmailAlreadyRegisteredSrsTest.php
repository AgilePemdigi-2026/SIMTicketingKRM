<?php

namespace Tests\Feature\SRS\Admin;

use App\Models\User;
use Tests\Support\PostgresTicketTestCase;

class StaffEmailAlreadyRegisteredSrsTest extends PostgresTicketTestCase
{
    public function test_admin_cannot_create_staff_account_with_registered_email(): void
    {
        // Given: an admin is authenticated.
        $admin = $this->account('admin');

        $this->actingAs($admin);

        // And: an existing account already uses the email.
        User::create([
            'name' => 'Existing Staff',
            'email' => 'registered.staff@example.com',
            'phone' => '081377788899',
            'password' => 'Existing@2026',
            'role' => 'petugas',
            'is_active' => true,
        ]);

        // When: the admin submits another account using the same email.
        $response = $this->from(route('admin.pengguna.index', [
            'tab' => 'petugas',
        ]))->post(route('admin.pengguna.store'), [
            'name' => 'Dimas Saputra',
            'email' => 'registered.staff@example.com',
            'phone' => '081377788899',
            'password' => 'Dimas@2026',
            'password_confirmation' => 'Dimas@2026',
        ]);

        // Then: validation prevents the account from being created.
        $response->assertRedirect(route('admin.pengguna.index', [
            'tab' => 'petugas',
        ]));

        $response->assertSessionHasErrors('email');

        // And: the existing account remains unchanged.
        $this->assertDatabaseCount('users', 2);

        $this->assertDatabaseHas('users', [
            'name' => 'Existing Staff',
            'email' => 'registered.staff@example.com',
            'role' => 'petugas',
        ]);

        $this->assertDatabaseMissing('users', [
            'name' => 'Dimas Saputra',
            'email' => 'registered.staff@example.com',
        ]);
    }
}
