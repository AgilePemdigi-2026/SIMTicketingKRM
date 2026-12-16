<?php

namespace Tests\Feature\SRS\Wisatawan;

use Tests\Support\PostgresTicketTestCase;

class DuplicateRegistrationSrsTest extends PostgresTicketTestCase
{
    public function test_registration_is_rejected_when_email_and_identity_number_are_already_registered(): void
    {
        // Given: sudah ada akun wisatawan dengan email dan identitas tersebut.
        $existingUser = $this->account('wisatawan');

        $existingUser->forceFill([
            'name' => 'Pengguna Terdaftar',
            'email' => 'registered@example.com',
            'identity_number' => '3578124509010001',
            'phone' => '081234567890',
        ])->save();

        // And: wisatawan membuka halaman pendaftaran.
        $this->get('/register')
            ->assertOk();

        // When: wisatawan mencoba mendaftar menggunakan data yang sama.
        $response = $this->from('/register')->post('/register', [
            'name' => 'Nadia Putri',
            'identity_number' => '3578124509010001',
            'phone' => '081234567890',
            'email' => 'registered@example.com',
            'password' => 'Nadia@2026',
            'password_confirmation' => 'Nadia@2026',
            'visitor_type' => 'domestik',
        ]);

        // Then: pendaftaran ditolak dan kembali ke halaman register.
        $response->assertRedirect('/register');
        $response->assertSessionHasErrors([
            'email',
            'identity_number',
        ]);

        // Pastikan tidak ada akun baru yang dibuat.
        $this->assertDatabaseCount('users', 1);
    }
}
