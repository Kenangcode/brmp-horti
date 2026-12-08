<?php

namespace Tests\Feature;

use App\Models\CocopeatSetting;
use App\Models\SensorData;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CocopeatControlTest extends TestCase
{
    use RefreshDatabase;

    private function iotHeaders(): array
    {
        return ['X-API-KEY' => env('IOT_API_KEY', 'brmp_default_secret_123')];
    }

    public function test_control_page_shows_active_cocopeat_panel(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('control'))
            ->assertOk()
            ->assertSee('Jadwal Penyiraman Otomatis')
            ->assertSee('Parameter Otomatis (Threshold)')
            ->assertSee('Eksekusi Pompa Manual')
            ->assertDontSee('Panel kontrol Media Cocopeat aktif');
    }

    public function test_cocopeat_settings_can_be_updated(): void
    {
        CocopeatSetting::current()->update([
            'mode' => 'manual',
            'is_running' => true,
            'started_at' => now(),
        ]);

        $this->actingAs(User::factory()->create())
            ->postJson(route('cocopeat.settings'), [
                'mode' => 'manual',
                'pump_manual_state' => 'on',
                'threshold_humidity' => 35,
                'threshold_temperature' => 34,
                'schedule_enabled' => true,
                'schedule_type' => 'interval',
                'schedule_interval_minutes' => 360,
                'schedule_times' => [],
                'schedule_duration_seconds' => 15,
            ])
            ->assertOk()
            ->assertJsonPath('setting.mode', 'manual')
            ->assertJsonPath('setting.pump_manual_state', 'on')
            ->assertJsonPath('schedule_summary', '6 jam sekali • 15 dtk');

        $this->assertDatabaseHas('cocopeat_settings', [
            'mode' => 'manual',
            'pump_manual_state' => 'on',
            'threshold_humidity' => 35,
            'threshold_temperature' => 34,
            'schedule_enabled' => true,
            'schedule_interval_minutes' => 360,
            'schedule_duration_seconds' => 15,
        ]);
    }

    public function test_cocopeat_schedule_requires_time_when_type_times(): void
    {
        $this->actingAs(User::factory()->create())
            ->postJson(route('cocopeat.settings'), [
                'schedule_enabled' => true,
                'schedule_type' => 'times',
                'schedule_times' => [],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('schedule_times');
    }

    public function test_cocopeat_stop_keeps_mode_and_marks_stopped(): void
    {
        CocopeatSetting::current()->update([
            'mode' => 'auto',
            'is_running' => true,
            'started_at' => now(),
        ]);

        $this->actingAs(User::factory()->create())
            ->postJson(route('cocopeat.settings'), ['is_running' => false])
            ->assertOk()
            ->assertJsonPath('setting.mode', 'auto')
            ->assertJsonPath('setting.is_running', false)
            ->assertJsonPath('setting.pump_manual_state', 'off');
    }

    public function test_cocopeat_starting_new_session_requires_variety(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->postJson(route('cocopeat.settings'), ['is_running' => true])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Pilih varietas terlebih dahulu sebelum menyalakan alat.');

        $this->actingAs($user)->postJson(route('cocopeat.settings'), [
            'is_running' => true,
            'plant_variety' => 'cabai_rawit',
        ])
            ->assertOk()
            ->assertJsonPath('setting.mode', 'manual')
            ->assertJsonPath('setting.is_running', true)
            ->assertJsonPath('setting.plant_variety', 'cabai_rawit');

        $this->assertNotNull(CocopeatSetting::current()->started_at);
    }

    public function test_resuming_cocopeat_auto_keeps_saved_schedule(): void
    {
        CocopeatSetting::current()->update([
            'mode' => 'manual',
            'is_running' => true,
            'started_at' => now(),
            'schedule_enabled' => true,
            'schedule_type' => 'interval',
            'schedule_interval_minutes' => 180,
            'schedule_duration_seconds' => 12,
        ]);

        $this->actingAs(User::factory()->create())
            ->postJson(route('cocopeat.settings'), ['mode' => 'auto'])
            ->assertOk()
            ->assertJsonPath('setting.mode', 'auto')
            ->assertJsonPath('setting.is_running', true)
            ->assertJsonPath('setting.schedule_interval_minutes', 180)
            ->assertJsonPath('schedule_summary', '3 jam sekali • 12 dtk');
    }

    public function test_control_page_shows_cocopeat_running_status_and_stop_button(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('control'))
            ->assertOk()
            ->assertSee('Alat Sedang Jalan')
            ->assertSee('Hentikan Alat')
            ->assertSee('Mode Otomatis — Media Cocopeat');
    }

    public function test_cocopeat_schedule_can_be_updated_while_device_running(): void
    {
        CocopeatSetting::current()->update(['mode' => 'auto', 'is_running' => true]);

        $this->actingAs(User::factory()->create())
            ->postJson(route('cocopeat.settings'), [
                'schedule_enabled' => true,
                'schedule_type' => 'interval',
                'schedule_interval_minutes' => 30,
                'schedule_start_time' => '07:00',
                'schedule_end_time' => '17:00',
                'schedule_times' => [],
                'schedule_duration_seconds' => 8,
            ])
            ->assertOk()
            ->assertJsonPath('setting.is_running', true)
            ->assertJsonPath('schedule_summary', '07:00-17:00 • 30 menit sekali • 8 dtk');

        $this->assertDatabaseHas('cocopeat_settings', [
            'mode' => 'auto',
            'is_running' => true,
            'schedule_interval_minutes' => 30,
        ]);
    }

    public function test_cocopeat_schedule_window_is_validated(): void
    {
        $this->actingAs(User::factory()->create())
            ->postJson(route('cocopeat.settings'), [
                'schedule_enabled' => true,
                'schedule_type' => 'interval',
                'schedule_interval_minutes' => 30,
                'schedule_start_time' => '10:00',
                'schedule_end_time' => '09:00',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('schedule_end_time');
    }

    public function test_control_page_shows_cocopeat_schedule_editor(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('control'))
            ->assertOk()
            ->assertSee('coco-schedule-enabled', false);
    }

    public function test_cocopeat_pump_state_is_validated(): void
    {
        $this->actingAs(User::factory()->create())
            ->postJson(route('cocopeat.settings'), ['pump_manual_state' => 'maybe'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('pump_manual_state');
    }

    public function test_cocopeat_config_endpoint_exposes_settings(): void
    {
        CocopeatSetting::current()->update([
            'mode' => 'manual',
            'is_running' => true,
            'started_at' => now(),
            'pump_manual_state' => 'on',
            'threshold_humidity' => 35,
            'threshold_temperature' => 34,
            'schedule_enabled' => true,
            'schedule_type' => 'interval',
            'schedule_interval_minutes' => 360,
            'schedule_start_time' => '06:00',
            'schedule_end_time' => '18:00',
            'schedule_duration_seconds' => 15,
        ]);

        $this->getJson('/api/cocopeat/config', $this->iotHeaders())
            ->assertOk()
            ->assertJsonPath('data.mode', 'manual')
            ->assertJsonPath('data.plant_variety', 'cabai_rawit')
            ->assertJsonPath('data.plant_label', 'Cabai Rawit')
            ->assertJsonPath('data.is_running', true)
            ->assertJsonPath('data.pump_manual_state', 'on')
            ->assertJsonPath('data.threshold_humidity', 35)
            ->assertJsonPath('data.threshold_temperature', 34)
            ->assertJsonPath('data.schedule.enabled', true)
            ->assertJsonPath('data.schedule.interval_minutes', 360)
            ->assertJsonPath('data.schedule.start_time', '06:00')
            ->assertJsonPath('data.schedule.end_time', '18:00')
            ->assertJsonPath('data.schedule.duration_seconds', 15);
    }

    public function test_cocopeat_overview_returns_moisture_and_temperature_series(): void
    {
        $user = User::factory()->create();

        SensorData::create([
            'type' => 'cocopeat',
            'suhu_tanah' => 28.5,
            'kelembapan_tanah' => 62,
            'ph_tanah' => null,
            'pompa_aktif' => false,
            'tds_ppm' => 850,
        ]);

        $this->actingAs($user)
            ->getJson(route('cocopeat.overview'))
            ->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('series.moisture.0', 62)
            ->assertJsonPath('series.temp.0', 28.5)
            ->assertJsonPath('setting.mode', CocopeatSetting::current()->mode);
    }

    public function test_cocopeat_status_endpoint_returns_latest_without_chart_series(): void
    {
        $user = User::factory()->create();

        SensorData::create([
            'type' => 'cocopeat',
            'suhu_tanah' => 28.5,
            'kelembapan_tanah' => 62,
            'ph_tanah' => null,
            'pompa_aktif' => false,
            'tds_ppm' => 850,
        ]);

        $this->actingAs($user)
            ->getJson(route('cocopeat.status'))
            ->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('latest.kelembapan_tanah', 62)
            ->assertJsonMissingPath('series');
    }

    public function test_cocopeat_config_requires_api_key(): void
    {
        $this->getJson('/api/cocopeat/config')->assertUnauthorized();
    }
}
