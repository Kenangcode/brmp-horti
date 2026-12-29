<?php

namespace Tests\Feature;

use App\Models\DosingCommand;
use App\Models\HydroponicSetting;
use App\Models\SensorData;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Notifikasi lonceng: perangkat offline, menunggu pengadukan, dosing tertunda.
 */
class AlertsTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_read_alerts(): void
    {
        $this->getJson(route('alerts'))->assertUnauthorized();
    }

    public function test_offline_devices_raise_alerts(): void
    {
        $response = $this->actingAs(User::factory()->create())
            ->getJson(route('alerts'))
            ->assertOk();

        $titles = collect($response->json('alerts'))->pluck('title')->all();

        $this->assertContains('Hidroponik DFT offline', $titles);
        $this->assertContains('Irigasi Tetes Cocopeat offline', $titles);
    }

    public function test_mixing_pending_raises_alert(): void
    {
        HydroponicSetting::current()->markMixingPending();

        $response = $this->actingAs(User::factory()->create())
            ->getJson(route('alerts'))
            ->assertOk();

        $titles = collect($response->json('alerts'))->pluck('title')->all();

        $this->assertContains('Tandon belum diaduk', $titles);
    }

    public function test_stale_dosing_command_raises_alert(): void
    {
        $command = DosingCommand::create([
            'media' => 'hidroponik',
            'pump' => 'A',
            'duration_seconds' => 3,
            'status' => 'pending',
        ]);
        $command->forceFill(['created_at' => now()->subMinutes(2)])->save();

        $response = $this->actingAs(User::factory()->create())
            ->getJson(route('alerts'))
            ->assertOk();

        $titles = collect($response->json('alerts'))->pluck('title')->all();

        $this->assertContains('1 perintah dosing tertunda', $titles);
    }

    public function test_fresh_data_removes_offline_alert(): void
    {
        foreach (['hidroponik', 'cocopeat'] as $type) {
            SensorData::create([
                'type' => $type,
                'tds_ppm' => 800,
                'suhu_air' => 28,
            ]);
        }

        $response = $this->actingAs(User::factory()->create())
            ->getJson(route('alerts'))
            ->assertOk();

        $titles = collect($response->json('alerts'))->pluck('title')->all();

        $this->assertNotContains('Hidroponik DFT offline', $titles);
        $this->assertNotContains('Irigasi Tetes Cocopeat offline', $titles);
    }
}
