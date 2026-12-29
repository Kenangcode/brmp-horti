<?php

namespace Tests\Feature;

use App\Models\DosingLog;
use App\Models\HydroponicSetting;
use App\Models\SensorData;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HydroponicTest extends TestCase
{
    use RefreshDatabase;

    private function iotHeaders(): array
    {
        return ['X-API-KEY' => env('IOT_API_KEY', 'brmp_default_secret_123')];
    }

    public function test_esp32_can_store_hydroponic_reading(): void
    {
        $this->postJson('/api/sensor/store', [
            'type' => 'hidroponik',
            'tds_ppm' => 1180.5,
            'suhu_air' => 26.4,
            'dosing_a_aktif' => true,
            'dosing_b_aktif' => false,
        ], $this->iotHeaders())->assertCreated();

        $this->assertDatabaseHas('sensor_data', [
            'type' => 'hidroponik',
            'tds_ppm' => 1180.5,
            'dosing_a_aktif' => true,
            'kelembapan_tanah' => null,
        ]);
    }

    public function test_esp32_can_store_hydroponic_ph_reading(): void
    {
        $this->postJson('/api/sensor/store', [
            'type' => 'hidroponik',
            'tds_ppm' => 1240,
            'ph_air' => 6.35,
        ], $this->iotHeaders())->assertCreated();

        $this->assertDatabaseHas('sensor_data', [
            'type' => 'hidroponik',
            'tds_ppm' => 1240,
            'ph_air' => 6.35,
        ]);
    }

    public function test_hydroponic_reading_requires_tds(): void
    {
        $this->postJson('/api/sensor/store', ['type' => 'hidroponik'], $this->iotHeaders())
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['tds_ppm']);
    }

    public function test_cocopeat_reading_without_soil_temperature_is_accepted(): void
    {
        $this->postJson('/api/sensor/store', [
            'type' => 'cocopeat',
            'kelembapan_tanah' => 62,
            'ph_tanah' => 6.4,
            'tds_ppm' => 850,
            'pompa_aktif' => false,
        ], $this->iotHeaders())->assertCreated();

        $this->assertDatabaseHas('sensor_data', [
            'type' => 'cocopeat',
            'tds_ppm' => 850,
            'suhu_tanah' => null,
        ]);
    }

    public function test_cocopeat_reading_without_soil_ph_is_accepted(): void
    {
        // Rangkaian cocopeat tidak memakai probe pH, jadi ph_tanah harus opsional.
        $this->postJson('/api/sensor/store', [
            'type' => 'cocopeat',
            'kelembapan_tanah' => 48,
            'tds_ppm' => 640,
            'pompa_aktif' => true,
        ], $this->iotHeaders())->assertCreated();

        $this->assertDatabaseHas('sensor_data', [
            'type' => 'cocopeat',
            'kelembapan_tanah' => 48,
            'tds_ppm' => 640,
            'ph_tanah' => null,
        ]);
    }

    public function test_legacy_soil_payload_still_works_as_cocopeat(): void
    {
        $this->postJson('/api/sensor/store', [
            'suhu_tanah' => 25, 'kelembapan_tanah' => 60, 'ph_tanah' => 6.5, 'pompa_aktif' => false,
        ], $this->iotHeaders())->assertCreated();

        $this->assertDatabaseHas('sensor_data', ['type' => 'cocopeat', 'suhu_tanah' => 25]);
    }

    public function test_latest_can_be_filtered_by_type(): void
    {
        SensorData::create(['type' => 'cocopeat', 'suhu_tanah' => 20, 'kelembapan_tanah' => 50, 'ph_tanah' => 6, 'pompa_aktif' => false]);
        SensorData::create(['type' => 'hidroponik', 'tds_ppm' => 1200, 'suhu_air' => 25]);

        $this->getJson('/api/sensor/latest?type=cocopeat')->assertJsonPath('data.suhu_tanah', 20);
        $this->getJson('/api/sensor/latest?type=hidroponik')->assertJsonPath('data.tds_ppm', 1200);
    }

    public function test_manual_dose_rejected_in_auto_mode(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson(route('hydroponic.dose'), ['pump' => 'A', 'duration_seconds' => 3])
            ->assertUnprocessable();

        $this->assertDatabaseCount('dosing_commands', 0);
    }

    public function test_manual_dose_flow_from_web_to_esp32_and_back(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson(route('hydroponic.settings'), [
                'mode' => 'manual',
                'plant_type' => 'pakcoy',
                'is_running' => true,
            ])
            ->assertOk();

        $this->actingAs($user)
            ->postJson(route('hydroponic.dose'), ['pump' => 'AB', 'duration_seconds' => 5])
            ->assertCreated();

        // Perintah untuk pompa berbeda ikut masuk antrian (tidak langsung ditolak).
        $this->actingAs($user)
            ->postJson(route('hydroponic.dose'), ['pump' => 'A', 'duration_seconds' => 2])
            ->assertCreated();

        // Antrian penuh: perintah ketiga ditolak.
        $this->actingAs($user)
            ->postJson(route('hydroponic.dose'), ['pump' => 'B', 'duration_seconds' => 2])
            ->assertStatus(409);

        // ESP32 polling: perintah tertua dikirim lebih dulu.
        $first = $this->getJson('/api/hydroponic/config', $this->iotHeaders())
            ->assertOk()
            ->assertJsonPath('data.mode', 'manual')
            ->assertJsonPath('data.command.pump', 'AB')
            ->assertJsonPath('data.command.duration_seconds', 5);

        $commandId = $first->json('data.command.id');

        // Perintah kedua (pompa A) menyusul pada polling berikutnya.
        $this->getJson('/api/hydroponic/config', $this->iotHeaders())
            ->assertJsonPath('data.command.pump', 'A');

        // Semua sudah terkirim -> tidak ada perintah tersisa.
        $this->getJson('/api/hydroponic/config', $this->iotHeaders())
            ->assertJsonPath('data.command', null);

        // ESP32 melapor hasil dosing
        $this->postJson('/api/dosing/log', [
            'pump' => 'AB', 'source' => 'manual', 'duration_seconds' => 5,
            'volume_ml' => 12.5, 'ppm_before' => 1100, 'ppm_after' => 1190, 'command_id' => $commandId,
        ], $this->iotHeaders())->assertCreated();

        $this->assertDatabaseHas('dosing_commands', ['id' => $commandId, 'status' => 'done']);
        $this->assertDatabaseHas('dosing_logs', ['dosing_command_id' => $commandId, 'user_id' => $user->id]);
    }

    public function test_dose_duration_is_limited_to_10_seconds(): void
    {
        $user = User::factory()->create();
        HydroponicSetting::current()->update(['mode' => 'manual']);

        $this->actingAs($user)
            ->postJson(route('hydroponic.dose'), ['pump' => 'A', 'duration_seconds' => 11])
            ->assertUnprocessable();
    }

    public function test_settings_are_validated_and_persisted(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson(route('hydroponic.settings'), ['setpoint_ppm' => 1300, 'hysteresis_ppm' => 40, 'dose_duration_seconds' => 4])
            ->assertOk();

        $this->assertDatabaseHas('hydroponic_settings', ['setpoint_ppm' => 1300, 'hysteresis_ppm' => 40, 'dose_duration_seconds' => 4]);

        $this->actingAs($user)
            ->postJson(route('hydroponic.settings'), ['setpoint_ppm' => 99999])
            ->assertUnprocessable();
    }

    public function test_device_endpoints_require_api_key(): void
    {
        $this->getJson('/api/hydroponic/config')->assertUnauthorized();
        $this->postJson('/api/dosing/log', [])->assertUnauthorized();
    }

    public function test_auto_mode_stores_selected_plant_and_parameters(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->postJson(route('hydroponic.settings'), [
            'mode' => 'auto',
            'plant_type' => 'pakcoy',
            'setpoint_ppm' => 1150,
            'hysteresis_ppm' => 45,
            'dose_duration_seconds' => 4,
        ])
            ->assertOk()
            ->assertJsonPath('setting.mode', 'auto')
            ->assertJsonPath('setting.plant_type', 'pakcoy')
            ->assertJsonPath('setting.is_running', true)
            ->assertJsonPath('plant_label', 'Pakcoy');

        $this->assertDatabaseHas('hydroponic_settings', [
            'mode' => 'auto',
            'plant_type' => 'pakcoy',
            'is_running' => true,
            'setpoint_ppm' => 1150,
            'hysteresis_ppm' => 45,
            'dose_duration_seconds' => 4,
        ]);
    }

    public function test_stopping_device_keeps_last_mode(): void
    {
        $user = User::factory()->create();
        HydroponicSetting::current()->update([
            'mode' => 'auto',
            'is_running' => true,
            'started_at' => now(),
        ]);

        $this->actingAs($user)->postJson(route('hydroponic.settings'), ['is_running' => false])
            ->assertOk()
            ->assertJsonPath('setting.mode', 'auto')
            ->assertJsonPath('setting.is_running', false);

        $this->assertDatabaseHas('hydroponic_settings', [
            'mode' => 'auto',
            'is_running' => false,
        ]);
    }

    public function test_starting_new_session_requires_plant_and_starts_in_manual_mode(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->postJson(route('hydroponic.settings'), ['is_running' => true])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Pilih tanaman terlebih dahulu sebelum menyalakan alat.');

        $this->actingAs($user)->postJson(route('hydroponic.settings'), [
            'is_running' => true,
            'plant_type' => 'pakcoy',
        ])
            ->assertOk()
            ->assertJsonPath('setting.mode', 'manual')
            ->assertJsonPath('setting.is_running', true)
            ->assertJsonPath('setting.plant_type', 'pakcoy');

        $this->assertNotNull(HydroponicSetting::current()->started_at);
    }

    public function test_stopped_session_resumes_with_last_mode_without_choosing_plant_again(): void
    {
        $user = User::factory()->create();
        HydroponicSetting::current()->update([
            'mode' => 'auto',
            'is_running' => false,
            'started_at' => now()->subDay(),
            'plant_type' => 'pakcoy',
        ]);

        $this->actingAs($user)->postJson(route('hydroponic.settings'), ['is_running' => true])
            ->assertOk()
            ->assertJsonPath('setting.mode', 'auto')
            ->assertJsonPath('setting.is_running', true)
            ->assertJsonPath('setting.plant_type', 'pakcoy');
    }

    public function test_switching_to_manual_keeps_device_running_until_stopped(): void
    {
        $user = User::factory()->create();
        HydroponicSetting::current()->update(['mode' => 'auto', 'is_running' => true]);

        $this->actingAs($user)->postJson(route('hydroponic.settings'), ['mode' => 'manual'])
            ->assertOk()
            ->assertJsonPath('setting.mode', 'manual')
            ->assertJsonPath('setting.is_running', true);
    }

    public function test_control_page_shows_running_and_stopped_status(): void
    {
        $user = User::factory()->create();
        HydroponicSetting::current()->update(['mode' => 'auto', 'is_running' => true]);

        $this->actingAs($user)->get(route('control.advanced'))
            ->assertOk()
            ->assertSee('Alat Sedang Jalan')
            ->assertSee('Hentikan Alat');

        HydroponicSetting::current()->update(['mode' => 'manual', 'is_running' => false]);

        $this->actingAs($user)->get(route('control.advanced'))
            ->assertOk()
            ->assertSee('Alat Berhenti');
    }

    public function test_unknown_plant_type_is_rejected(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->postJson(route('hydroponic.settings'), [
            'mode' => 'auto',
            'plant_type' => 'selada',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('plant_type');
    }

    public function test_control_page_shows_auto_mode_plant_popup(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('control.advanced'))
            ->assertOk()
            ->assertSee('Mode Otomatis')
            ->assertSee('Pakcoy')
            ->assertSee('Simpan & Aktifkan')
            ->assertSee('auto-plant', false);
    }

    public function test_device_config_exposes_selected_plant(): void
    {
        HydroponicSetting::current()->update([
            'plant_type' => 'pakcoy',
            'is_running' => true,
            'started_at' => now(),
        ]);

        $this->getJson('/api/hydroponic/config', $this->iotHeaders())
            ->assertOk()
            ->assertJsonPath('data.plant_type', 'pakcoy')
            ->assertJsonPath('data.is_running', true);
    }

    public function test_auto_mode_stores_dosing_schedule_interval(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->postJson(route('hydroponic.settings'), [
            'mode' => 'auto',
            'plant_type' => 'pakcoy',
            'is_running' => true,
            'schedule_enabled' => true,
            'schedule_type' => 'interval',
            'schedule_interval_minutes' => 90,
            'schedule_times' => [],
            'schedule_duration_seconds' => 4,
        ])
            ->assertOk()
            ->assertJsonPath('setting.schedule_enabled', true)
            ->assertJsonPath('setting.schedule_interval_minutes', 90)
            ->assertJsonPath('schedule_summary', '90 menit sekali • 4 dtk');

        $this->assertDatabaseHas('hydroponic_settings', [
            'schedule_enabled' => true,
            'schedule_type' => 'interval',
            'schedule_interval_minutes' => 90,
            'schedule_duration_seconds' => 4,
        ]);
    }

    public function test_auto_mode_stores_dosing_schedule_times(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->postJson(route('hydroponic.settings'), [
            'mode' => 'auto',
            'plant_type' => 'pakcoy',
            'is_running' => true,
            'schedule_enabled' => true,
            'schedule_type' => 'times',
            'schedule_times' => ['08:00', '16:30'],
            'schedule_duration_seconds' => 5,
        ])
            ->assertOk()
            ->assertJsonPath('schedule_summary', '08:00, 16:30 • 5 dtk');
    }

    public function test_enabled_schedule_requires_interval_or_times(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->postJson(route('hydroponic.settings'), [
            'schedule_enabled' => true,
            'schedule_type' => 'times',
            'schedule_times' => [],
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('schedule_times');

        $this->actingAs($user)->postJson(route('hydroponic.settings'), [
            'schedule_enabled' => true,
            'schedule_type' => 'interval',
            'schedule_interval_minutes' => null,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('schedule_interval_minutes');
    }

    public function test_resuming_auto_mode_keeps_saved_schedule(): void
    {
        $user = User::factory()->create();
        HydroponicSetting::current()->update([
            'mode' => 'manual',
            'is_running' => true,
            'started_at' => now(),
            'schedule_enabled' => true,
            'schedule_type' => 'interval',
            'schedule_interval_minutes' => 120,
            'schedule_duration_seconds' => 4,
        ]);

        $this->actingAs($user)->postJson(route('hydroponic.settings'), ['mode' => 'auto'])
            ->assertOk()
            ->assertJsonPath('setting.mode', 'auto')
            ->assertJsonPath('setting.is_running', true)
            ->assertJsonPath('setting.schedule_interval_minutes', 120)
            ->assertJsonPath('schedule_summary', '2 jam sekali • 4 dtk');
    }

    public function test_dosing_schedule_can_be_updated_while_device_running(): void
    {
        $user = User::factory()->create();
        HydroponicSetting::current()->update(['mode' => 'auto', 'is_running' => true]);

        $this->actingAs($user)->postJson(route('hydroponic.settings'), [
            'schedule_enabled' => true,
            'schedule_type' => 'interval',
            'schedule_interval_minutes' => 45,
            'schedule_start_time' => '08:00',
            'schedule_end_time' => '16:00',
            'schedule_times' => [],
            'schedule_duration_seconds' => 4,
        ])
            ->assertOk()
            ->assertJsonPath('setting.is_running', true)
            ->assertJsonPath('setting.mode', 'auto')
            ->assertJsonPath('schedule_summary', '08:00-16:00 • 45 menit sekali • 4 dtk');

        $this->assertDatabaseHas('hydroponic_settings', [
            'mode' => 'auto',
            'is_running' => true,
            'schedule_interval_minutes' => 45,
        ]);
    }

    public function test_schedule_window_must_be_complete_and_ordered(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->postJson(route('hydroponic.settings'), [
            'schedule_enabled' => true,
            'schedule_type' => 'interval',
            'schedule_interval_minutes' => 60,
            'schedule_start_time' => '10:00',
            'schedule_end_time' => '09:00',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('schedule_end_time');

        $this->actingAs($user)->postJson(route('hydroponic.settings'), [
            'schedule_enabled' => true,
            'schedule_type' => 'interval',
            'schedule_interval_minutes' => 60,
            'schedule_start_time' => '10:00',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('schedule_start_time');
    }

    public function test_control_page_has_step_wizard(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('control.advanced'))
            ->assertOk()
            // Stepper 4 langkah menggantikan sub-tab Mode Otomatis / Kontrol Manual.
            ->assertSee('flow-steps', false)
            ->assertSee('Langkah 1', false)
            ->assertSee('Irigasi Tetes Cocopeat')
            ->assertSee('id="step-hydro-alat"', false)
            ->assertSee('id="step-hydro-tanaman"', false)
            ->assertSee('id="step-coco-alat"', false)
            ->assertSee('id="step-coco-tanaman"', false)
            // Isi tiap langkah memakai penanda step, bukan sub-tab.
            ->assertSee('x-show="step === 1"', false)
            ->assertSee('x-show="step === 3"', false)
            ->assertSee('x-show="step === 4"', false);
    }

    public function test_control_page_has_hydroponic_schedule_editor(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('control.advanced'))
            ->assertOk()
            ->assertSee('hydrosch-schedule-enabled', false);
    }

    public function test_status_endpoint_returns_latest_without_chart_series(): void
    {
        $user = User::factory()->create();
        SensorData::create(['type' => 'hidroponik', 'tds_ppm' => 1210, 'suhu_air' => 26]);
        DosingLog::create(['pump' => 'A', 'source' => 'auto', 'duration_seconds' => 3]);

        $this->actingAs($user)->getJson(route('hydroponic.status'))
            ->assertOk()
            ->assertJsonPath('latest.tds_ppm', 1210)
            ->assertJsonCount(1, 'logs')
            ->assertJsonMissingPath('series');
    }

    public function test_overview_and_pages_render(): void
    {
        $user = User::factory()->create();
        SensorData::create(['type' => 'hidroponik', 'tds_ppm' => 1210, 'suhu_air' => 26]);
        DosingLog::create(['pump' => 'A', 'source' => 'auto', 'duration_seconds' => 3]);

        $this->actingAs($user)->getJson(route('hydroponic.overview'))
            ->assertOk()
            ->assertJsonPath('latest.tds_ppm', 1210)
            ->assertJsonCount(1, 'logs');

        $this->actingAs($user)->get(route('dashboard'))->assertOk();
        $this->actingAs($user)->get(route('control.advanced'))->assertOk();
        $this->actingAs($user)->get(route('history', ['type' => 'hidroponik']))->assertOk()->assertSee('1210');
    }
}
