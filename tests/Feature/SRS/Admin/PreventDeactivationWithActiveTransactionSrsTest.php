<?php

namespace Tests\Feature\SRS\Admin;

use App\Models\FacilityReservation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\PostgresTicketTestCase;

class PreventDeactivationWithActiveTransactionSrsTest extends PostgresTicketTestCase
{
    public function test_admin_cannot_deactivate_user_with_active_reservation(): void
    {
        // Given: admin is logged in
        $admin = $this->account('admin');
        $this->actingAs($admin);

        // And: Nadia Putri has an active account
        $user = $this->account('wisatawan');

        $user->update([
            'name' => 'Nadia Putri',
            'is_active' => true,
        ]);

        // Get existing facility and session from demo seeder
        $facility = DB::table('fasilitas')->first();

        $this->assertNotNull($facility, 'No facility data found.');

        $session = DB::table('sesi_fasilitas')
            ->where('id_fasilitas', $facility->id_fasilitas)
            ->first();

        $this->assertNotNull($session, 'No facility session data found.');

        // And: Nadia has an active facility reservation
        FacilityReservation::create([
            'code' => (string) Str::uuid(),
            'invoice_number' => 'INV-SRS-' . strtoupper(Str::random(12)),
            'user_id' => $user->id,
            'id_fasilitas' => $facility->id_fasilitas,
            'id_sesi' => $session->id_sesi,
            'facility_name' => 'Fasilitas SRS',
            'session_name' => 'Sesi SRS',
            'visit_date' => now('Asia/Jakarta')->addDay()->toDateString(),
            'start_time' => '09:00:00',
            'end_time' => '10:00:00',
            'duration_minutes' => 60,
            'participant_count' => 2,
            'customer_name' => 'Nadia Putri',
            'identity_number' => '3578124509010001',
            'phone' => '081234567890',
            'email' => $user->email,
            'purpose' => 'Pengujian SRS',
            'additional_information' => null,
            'unit_price' => 50000,
            'total_amount' => 100000,
            'administrative_status' => 'confirmed',
            'capacity_hold_until' => now('Asia/Jakarta')->addDay(),
        ]);

        $indexUrl = route('admin.pengguna.index', [
            'tab' => 'wisatawan',
        ]);

        $this->get($indexUrl)
            ->assertOk()
            ->assertSee('Nadia Putri')
            ->assertSee('Aktif')
            ->assertSee('Nonaktifkan');

        // When: admin attempts to deactivate Nadia's account
        $response = $this->patch(
            route('admin.pengguna.update-status', $user->id)
        );

        // Then: system rejects the deactivation
        $response->assertRedirect($indexUrl)
            ->assertSessionHas(
                'error',
                'Akun tidak dapat dinonaktifkan karena masih memiliki transaksi/reservasi aktif'
            );

        // And: Nadia's account remains active
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Nadia Putri',
            'is_active' => true,
        ]);

        $this->get($indexUrl)
            ->assertOk()
            ->assertSee('Akun tidak dapat dinonaktifkan karena masih memiliki transaksi/reservasi aktif')
            ->assertSee('Nadia Putri')
            ->assertSee('Aktif');
    }
}
