<?php

namespace Tests\Feature\SRS\Wisatawan;

use Tests\Support\PostgresTicketTestCase;

class PasswordConfirmationSrsTest extends PostgresTicketTestCase
{
    public function test_password_confirmation_does_not_match_then_registration_succeeds_after_correction(): void
    {
        // Given: wisatawan membuka halaman pendaftaran.
        $this->get('/register')
            ->assertOk();

        // When: mengirim formulir dengan konfirmasi password yang berbeda.
        $response = $this->from('/register')->post('/register', [
            'name' => 'Nadia Putri',
            'identity_number' => '3578124509010001',
            'phone' => '081234567890',
            'email' => 'nadia.putri@example.com',
            'password' => 'Nadia@2026',
            'password_confirmation' => 'Nadia@2025',
            'visitor_type' => 'domestik',
        ]);

        // Then: pendaftaran ditolak dan kembali ke halaman register.
        $response->assertRedirect('/register');
        $response->assertSessionHasErrors(['password']);

        // When: konfirmasi password diperbaiki.
        $response = $this->post('/register', [
            'name' => 'Nadia Putri',
            'identity_number' => '3578124509010001',
            'phone' => '081234567890',
            'email' => 'nadia.putri@example.com',
            'password' => 'Nadia@2026',
            'password_confirmation' => 'Nadia@2026',
            'visitor_type' => 'domestik',
        ]);

        // Then: pendaftaran berhasil.
        $response->assertRedirect('/login');

        $this->assertDatabaseHas('users', [
            'name' => 'Nadia Putri',
            'email' => 'nadia.putri@example.com',
            'identity_number' => '3578124509010001',
            'visitor_type' => 'domestik',
            'role' => 'wisatawan',
        ]);
    }
}
