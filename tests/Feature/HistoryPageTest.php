<?php

namespace Tests\Feature;

use App\Models\DosingLog;
use App\Models\SensorData;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HistoryPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_history_page_renders_compact_tabs(): void
    {
        $user = User::factory()->create();
        $user->role = User::ROLE_ADMIN;
        $user->save();

        SensorData::create([
            'type' => 'hidroponik',
            'tds_ppm' => 1180,
            'suhu_air' => 27.4,
            'ph_air' => 6.35,
            'dosing_a_aktif' => true,
            'dosing_b_aktif' => false,
        ]);

        SensorData::create([
            'type' => 'cocopeat',
            'suhu_tanah' => 28.1,
            'kelembapan_tanah' => 65,
            'ph_tanah' => 6.4,
            'tds_ppm' => 850,
            'pompa_aktif' => false,
        ]);

        DosingLog::create([
            'user_id' => $user->id,
            'pump' => 'A',
            'source' => 'manual',
            'duration_seconds' => 3,
            'volume_ml' => 15.5,
            'ppm_before' => 1100,
            'ppm_after' => 1190,
        ]);

        $this->actingAs($user)
            ->get('/history')
            ->assertOk()
            ->assertSee('Monitor & Riwayat')
            ->assertSee('Status Alat & Sensor')
            ->assertSee('Data Sensor')
            ->assertSee('Dosing Nutrisi')
            ->assertSee('Hidroponik')
            ->assertSee('Cocopeat')
            ->assertSee('1190')
            ->assertSee('6.35')
            ->assertSee('850')
            ->assertSee('mon-hydro-ph', false)
            ->assertSee('Pump A aktif')
            ->assertSee('sm:hidden', false);

        $this->actingAs($user)
            ->get('/history?type=cocopeat')
            ->assertOk()
            ->assertDontSee('Dosing Nutrisi');
    }

    public function test_history_page_includes_live_monitor_panel(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/history?type=cocopeat')
            ->assertOk()
            ->assertSee('Status Alat &amp; Sensor', false)
            ->assertSee('mon-sensor-state', false)
            ->assertSee('mon-pump-a', false)
            ->assertSee('mon-coco-tds', false)
            ->assertSee('mon-coco-schedule', false)
            ->assertSee('setMonitorType', false)
            ->assertSee('setInterval(loadMonitorStatus, 10000)', false);
    }

    public function test_history_pagination_uses_light_gray_theme(): void
    {
        $user = User::factory()->create();

        foreach (range(1, 12) as $index) {
            SensorData::create([
                'type' => 'hidroponik',
                'tds_ppm' => 1000 + $index,
                'suhu_air' => 27.0,
                'dosing_a_aktif' => false,
                'dosing_b_aktif' => false,
            ]);
        }

        $this->actingAs($user)
            ->get('/history')
            ->assertOk()
            ->assertSee('Menampilkan')
            ->assertSee('aria-current="page"', false)
            ->assertSee('bg-gray-100', false)
            ->assertSee('bg-white', false);
    }
}
