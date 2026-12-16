<?php

namespace Tests\Feature\SRS\Admin;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tests\Support\PostgresTicketTestCase;

class AddStaffAccountSrsTest extends PostgresTicketTestCase
{
    public function test_admin_can_successfully_add_a_staff_account(): void
    {
        // Given: an admin is authenticated.
        $admin = $this->account('admin');

        $this->actingAs($admin);

        // When: the admin opens the staff tab.
        $response = $this->get(route('admin.pengguna.index', [
            'tab' => 'petugas',
        ]));

        // Then: the staff management page is displayed.
        $response->assertOk()
            ->assertSee('Manajemen Pengguna')
            ->assertSee('Tambah Akun Petugas')
            ->assertSee('+ Tambah Petugas');

        // When: the admin submits a new staff account.
        $response = $this->post(route('admin.pengguna.store'), [
            'name' => 'Dimas Saputra',
            'email' => 'dimas.saputra@example.com',
            'phone' => '081377788899',
            'password' => 'Dimas@2026',
            'password_confirmation' => 'Dimas@2026',
        ]);

        // Then: the admin is redirected to the staff list.
        $response->assertRedirect(route('admin.pengguna.index', [
            'tab' => 'petugas',
        ]));

        $response->assertSessionHas(
            'success',
            'Akun Petugas berhasil dibuat.'
        );

        // And: the staff account is stored correctly.
        $staff = User::where(
            'email',
            'dimas.saputra@example.com'
        )->firstOrFail();

        $this->assertSame('Dimas Saputra', $staff->name);
        $this->assertSame('081377788899', $staff->phone);
        $this->assertSame('petugas', $staff->role);
        $this->assertTrue((bool) $staff->is_active);
        $this->assertTrue(Hash::check('Dimas@2026', $staff->password));

        // And: the new staff account appears in the list.
        $this->get(route('admin.pengguna.index', [
            'tab' => 'petugas',
        ]))
            ->assertOk()
            ->assertSee('Dimas Saputra')
            ->assertSee('dimas.saputra@example.com')
            ->assertSee('Petugas')
            ->assertSee('Aktif');
    }
}
