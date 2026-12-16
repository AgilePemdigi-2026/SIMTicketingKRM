<?php

namespace Tests\Feature\SRS\Wisatawan;

use App\Models\User;
use Tests\Support\PostgresTicketTestCase;

class RegistrationSrsTest extends PostgresTicketTestCase
{
    public function test_successful_tourist_account_registration(): void
    {
        // Given: wisatawan membuka halaman pendaftaran.
        $this->get('/register')
            ->assertOk();

        // When: wisatawan mengisi formulir dan menekan tombol Daftar.
        $response = $this->post('/register', [
            'name' => 'Nadia Putri',
            'identity_number' => '3578124509010001',
            'phone' => '081234567890',
            'email' => 'nadia.putri@example.com',
            'password' => 'Nadia@2026',
            'password_confirmation' => 'Nadia@2026',
            'visitor_type' => 'domestik',
        ]);

        // Then: wisatawan diarahkan ke halaman login.
        $response->assertRedirect('/login');

        // Pastikan akun wisatawan berhasil tersimpan.
        $this->assertDatabaseHas('users', [
            'name' => 'Nadia Putri',
            'identity_number' => '3578124509010001',
            'phone' => '081234567890',
            'email' => 'nadia.putri@example.com',
            'visitor_type' => 'domestik',
            'role' => 'wisatawan',
        ]);

        // Pastikan halaman login dapat dibuka dan pesan sukses tampil.
        $this->get('/login')
            ->assertOk()
            ->assertSee('Selamat datang kembali')
            ->assertSee('Pendaftaran berhasil! Silakan login.');
    }
}
