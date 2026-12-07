<?php

namespace Tests\Feature;

use App\Models\HydroponicSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    public function test_admin_can_view_user_management_page(): void
    {
        $this->actingAs($this->admin())
            ->get('/admin')
            ->assertOk()
            ->assertSee('Kelola Pengguna')
            ->assertSee('Varietas Tanaman')
            ->assertSee('Petugas Lapangan');
    }

    public function test_petugas_lapangan_cannot_access_user_management_page(): void
    {
        $this->actingAs(User::factory()->petugasLapangan()->create())
            ->get('/users')
            ->assertForbidden();
    }

    public function test_admin_can_create_petugas_lapangan_account(): void
    {
        $response = $this->actingAs($this->admin())->post('/users', [
            'name' => 'Petugas Baru',
            'email' => 'petugas@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response->assertRedirect(route('admin.index'));

        $user = User::where('email', 'petugas@example.com')->first();

        $this->assertNotNull($user);
        $this->assertSame(User::ROLE_PETUGAS_LAPANGAN, $user->role);
        $this->assertNotNull($user->email_verified_at);
    }

    public function test_petugas_lapangan_has_the_same_operational_access_as_admin(): void
    {
        $petugas = User::factory()->petugasLapangan()->create();

        $this->actingAs($petugas)->get('/dashboard')->assertOk();
        $this->actingAs($petugas)->get('/control')->assertOk();
        $this->actingAs($petugas)->get('/history')->assertOk();
        $this->actingAs($petugas)->get('/plant-log')->assertOk();
        $this->actingAs($petugas)->get('/sensor/export')->assertOk();
    }

    public function test_petugas_lapangan_can_send_manual_dosing_command(): void
    {
        $petugas = User::factory()->petugasLapangan()->create();

        HydroponicSetting::current()->update([
            'mode' => 'manual',
            'is_running' => true,
            'started_at' => now(),
        ]);

        $this->actingAs($petugas)
            ->postJson('/hydroponic/dose', ['pump' => 'A', 'duration_seconds' => 3])
            ->assertCreated();
    }

    public function test_admin_can_update_user_role(): void
    {
        $admin = $this->admin();
        $petugas = User::factory()->petugasLapangan()->create();

        $this->actingAs($admin)
            ->patch(route('users.update', $petugas), [
                'name' => 'Nama Diubah',
                'email' => $petugas->email,
                'role' => User::ROLE_ADMIN,
            ])
            ->assertRedirect(route('admin.index'));

        $petugas->refresh();

        $this->assertSame('Nama Diubah', $petugas->name);
        $this->assertSame(User::ROLE_ADMIN, $petugas->role);
    }

    public function test_admin_cannot_delete_own_account(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->delete(route('users.destroy', $admin))
            ->assertSessionHasErrors('user');

        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }

    public function test_last_admin_cannot_be_demoted(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->patch(route('users.update', $admin), [
                'name' => $admin->name,
                'email' => $admin->email,
                'role' => User::ROLE_PETUGAS_LAPANGAN,
            ])
            ->assertSessionHasErrors('role');

        $this->assertSame(User::ROLE_ADMIN, $admin->fresh()->role);
    }
}
