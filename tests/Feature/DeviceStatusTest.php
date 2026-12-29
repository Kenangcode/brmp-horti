<?php

namespace Tests\Feature;

use App\Models\SensorData;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Indikator status perangkat di top bar: satu status per alat, tidak perlu
 * menunggu keduanya; online = data sensor <= 2 menit terakhir.
 */
class DeviceStatusTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_read_device_status(): void
    {
        $this->getJson(route('status.devices'))->assertUnauthorized();
    }

    public function test_status_reports_each_device_independently(): void
    {
        SensorData::create([
            'type' => 'hidroponik',
            'tds_ppm' => 800,
            'ph_air' => 6.2,
            'suhu_air' => 28,
        ]);

        SensorData::create([
            'type' => 'cocopeat',
            'tds_ppm' => 700,
            'suhu_air' => 29,
        ])->forceFill(['created_at' => now()->subMinutes(10)])->save();

        $response = $this->actingAs(User::factory()->create())
            ->getJson(route('status.devices'))
            ->assertOk();

        $response->assertJsonPath('hidroponik.online', true)
            ->assertJsonPath('cocopeat.online', false);
    }

    public function test_status_without_any_data(): void
    {
        $this->actingAs(User::factory()->create())
            ->getJson(route('status.devices'))
            ->assertOk()
            ->assertJsonPath('hidroponik.online', false)
            ->assertJsonPath('cocopeat.online', false);
    }
}
