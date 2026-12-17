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

        // Then: the staff list is displayed without the creation form.
        $response->assertOk()
            ->assertSee('Manajemen Pengguna')
            ->assertSee('+ Tambah Pengguna')
            ->assertDontSee('id="staff-create-form"', false);

        // The tourist tab does not offer creation, even with a create parameter.
        $this->get(route('admin.pengguna.index', [
            'tab' => 'wisatawan',
            'create' => 1,
        ]))
            ->assertOk()
            ->assertDontSee('+ Tambah Pengguna')
            ->assertDontSee('id="staff-create-form"', false);

        // When: the admin clicks Tambah Pengguna on the staff tab.
        $createUrl = route('admin.pengguna.index', [
            'tab' => 'petugas',
            'create' => 1,
        ]);

        $this->get($createUrl)
            ->assertOk()
            ->assertSee('Tambah Akun Petugas')
            ->assertSee('id="staff-create-form"', false)
            ->assertSee('Simpan Pengguna');

        // When: the admin submits a new account, a supplied role cannot override staff.
        $response = $this->from($createUrl)->post(route('admin.pengguna.store'), [
            'role' => 'wisatawan',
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
            ->assertDontSee('id="staff-create-form"', false)
            ->assertSee('Dimas Saputra')
            ->assertSee('dimas.saputra@example.com')
            ->assertSee('Petugas')
            ->assertSee('Aktif');
    }
}
