<?php

namespace Tests\Feature;

use App\Models\PlantLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_shows_operational_overview_and_new_navigation(): void
    {
        $user = User::factory()->create();

        PlantLog::create([
            'user_id' => $user->id,
            'type' => 'hidroponik',
            'title' => 'Catatan dashboard',
            'description' => 'Pengecekan rutin.',
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Panen Bulan Ini')
            ->assertSee('Stok Menipis')
            ->assertSee('Tren Nutrisi')
            ->assertSee('Catatan dashboard')
            ->assertSee('Pusat Kontrol')
            ->assertSee('Stok Bahan')
            ->assertSee('Catatan & Panen')
            ->assertDontSee('Siklus & Tugas')
            ->assertDontSee('Kalkulator & SOP');
    }
}
