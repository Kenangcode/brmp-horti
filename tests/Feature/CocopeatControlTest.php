<?php

namespace Tests\Feature;

use App\Models\CocopeatSetting;
use App\Models\DosingCommand;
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
            ->get(route('control.advanced'))
            ->assertOk()
            ->assertSee('Jadwal Penyiraman Otomatis')
            ->assertSee('Parameter Otomatis')
            ->assertSee('Buka / Tutup Irigasi')
            ->assertSee('Status Valve Irigasi')
            ->assertSee('Aktifkan Sesi Kontrol')
            ->assertDontSee('>Nyalakan Alat<', false)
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
            ->get(route('control.advanced'))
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
            ->get(route('control.advanced'))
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
            ->assertJsonPath('device_online', true)
            ->assertJsonMissingPath('series');
    }

    public function test_cocopeat_config_requires_api_key(): void
    {
        $this->getJson('/api/cocopeat/config')->assertUnauthorized();
    }

    public function test_control_page_shows_cocopeat_nutrient_dosing_panel(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('control.advanced'))
            ->assertOk()
            ->assertSee('Dosing Nutrisi Manual')
            ->assertSee('Nutrisi Toren')
            ->assertSee('coco-setpoint', false)
            ->assertSee('coco-dose-duration', false)
            ->assertSee('cocopeat/dose', false);
    }

    public function test_cocopeat_nutrient_parameters_are_saved_and_exposed(): void
    {
        $user = User::factory()->create();
        CocopeatSetting::current()->update([
            'mode' => 'manual',
            'is_running' => true,
            'started_at' => now(),
        ]);

        $this->actingAs($user)
            ->postJson(route('cocopeat.settings'), [
                'setpoint_ppm' => 1100,
                'hysteresis_ppm' => 40,
                'dose_duration_seconds' => 4,
            ])
            ->assertOk()
            ->assertJsonPath('setting.setpoint_ppm', 1100)
            ->assertJsonPath('setting.hysteresis_ppm', 40)
            ->assertJsonPath('setting.dose_duration_seconds', 4);

        $this->getJson('/api/cocopeat/config', $this->iotHeaders())
            ->assertOk()
            ->assertJsonPath('data.setpoint_ppm', 1100)
            ->assertJsonPath('data.hysteresis_ppm', 40)
            ->assertJsonPath('data.dose_duration_seconds', 4);
    }

    public function test_cocopeat_nutrient_parameters_are_validated(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson(route('cocopeat.settings'), ['setpoint_ppm' => 5000])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('setpoint_ppm');

        $this->actingAs($user)
            ->postJson(route('cocopeat.settings'), ['dose_duration_seconds' => 11])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('dose_duration_seconds');
    }

    public function test_cocopeat_manual_nutrient_dose_rejected_outside_manual_mode(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson(route('cocopeat.dose'), ['pump' => 'A', 'duration_seconds' => 3])
            ->assertUnprocessable();

        $this->assertDatabaseCount('dosing_commands', 0);
    }

    public function test_cocopeat_manual_nutrient_dose_flows_to_device_and_back(): void
    {
        $user = User::factory()->create();
        CocopeatSetting::current()->update([
            'mode' => 'manual',
            'is_running' => true,
            'started_at' => now(),
        ]);

        $this->actingAs($user)
            ->postJson(route('cocopeat.dose'), ['pump' => 'AB', 'duration_seconds' => 4])
            ->assertCreated();

        // Pompa berbeda boleh diantrikan (mis. pompa A setelah A+B).
        $this->actingAs($user)
            ->postJson(route('cocopeat.dose'), ['pump' => 'A', 'duration_seconds' => 2])
            ->assertCreated();

        // Antrian penuh: perintah ketiga ditolak sampai salah satu selesai.
        $this->actingAs($user)
            ->postJson(route('cocopeat.dose'), ['pump' => 'B', 'duration_seconds' => 2])
            ->assertStatus(409)
            ->assertJsonPath('message', 'Antrian dosing sudah penuh (2 perintah). Tunggu perintah sebelumnya selesai.');

        $first = $this->getJson('/api/cocopeat/config', $this->iotHeaders())
            ->assertOk()
            ->assertJsonPath('data.command.pump', 'AB')
            ->assertJsonPath('data.command.duration_seconds', 4);

        $commandId = $first->json('data.command.id');

        // Perintah kedua (pompa A) terkirim pada polling berikutnya, tidak hilang.
        $this->getJson('/api/cocopeat/config', $this->iotHeaders())
            ->assertJsonPath('data.command.pump', 'A');

        // Keduanya sudah terkirim -> tidak dikirim dua kali.
        $this->getJson('/api/cocopeat/config', $this->iotHeaders())
            ->assertJsonPath('data.command', null);

        // ESP32 melapor hasil dosing ke endpoint log yang sama
        $this->postJson('/api/dosing/log', [
            'pump' => 'AB', 'source' => 'manual', 'duration_seconds' => 4,
            'ppm_before' => 900, 'ppm_after' => 990, 'command_id' => $commandId,
        ], $this->iotHeaders())->assertCreated();

        $this->assertDatabaseHas('dosing_commands', [
            'id' => $commandId,
            'status' => 'done',
            'media' => 'cocopeat',
        ]);
    }

    public function test_stale_dosing_command_expires_and_unlocks_the_button(): void
    {
        $user = User::factory()->create();
        CocopeatSetting::current()->update([
            'mode' => 'manual',
            'is_running' => true,
            'started_at' => now(),
        ]);

        // Perintah yang tidak pernah dilaporkan perangkat (mis. ESP32 mati).
        $stale = DosingCommand::create([
            'media' => 'cocopeat',
            'pump' => 'A',
            'duration_seconds' => 3,
            'status' => 'pending',
        ]);
        $stale->forceFill(['created_at' => now()->subMinutes(3)])->save();

        // Tidak boleh mengunci tombol selamanya.
        $this->actingAs($user)
            ->postJson(route('cocopeat.dose'), ['pump' => 'B', 'duration_seconds' => 2])
            ->assertCreated();

        $this->assertDatabaseHas('dosing_commands', ['id' => $stale->id, 'status' => 'expired']);
    }

    public function test_same_pump_double_click_is_ignored(): void
    {
        $user = User::factory()->create();
        CocopeatSetting::current()->update([
            'mode' => 'manual',
            'is_running' => true,
            'started_at' => now(),
        ]);

        $this->actingAs($user)
            ->postJson(route('cocopeat.dose'), ['pump' => 'A', 'duration_seconds' => 2])
            ->assertCreated();

        $this->actingAs($user)
            ->postJson(route('cocopeat.dose'), ['pump' => 'A', 'duration_seconds' => 2])
            ->assertStatus(429);

        $this->assertDatabaseCount('dosing_commands', 1);
    }

    public function test_cocopeat_and_hydroponic_commands_do_not_leak_between_devices(): void
    {
        DosingCommand::create([
            'media' => 'hidroponik',
            'pump' => 'A',
            'duration_seconds' => 3,
            'status' => 'pending',
        ]);

        // Perangkat cocopeat tidak boleh menerima perintah hidroponik
        $this->getJson('/api/cocopeat/config', $this->iotHeaders())
            ->assertOk()
            ->assertJsonPath('data.command', null);

        // Dan perintah hidroponik tetap menunggu untuk perangkatnya sendiri
        $this->getJson('/api/hydroponic/config', $this->iotHeaders())
            ->assertOk()
            ->assertJsonPath('data.command.pump', 'A');
    }

    public function test_cocopeat_dosing_log_holds_device_until_mixing_confirmed(): void
    {
        $user = User::factory()->create();

        // ESP32 melapor injeksi nutrisi ke toren selesai.
        $this->postJson('/api/dosing/log', [
            'media' => 'cocopeat',
            'pump' => 'AB',
            'source' => 'auto',
            'duration_seconds' => 3,
            'ppm_before' => 800,
            'ppm_after' => 910,
        ], $this->iotHeaders())->assertCreated();

        $this->assertDatabaseHas('dosing_logs', ['media' => 'cocopeat', 'pump' => 'AB']);
        $this->assertNotNull(CocopeatSetting::current()->mixing_pending_since);

        // Selama belum diaduk, perangkat diminta menahan irigasi & dosing otomatis.
        $this->getJson('/api/cocopeat/config', $this->iotHeaders())
            ->assertOk()
            ->assertJsonPath('data.mixing.required', true)
            ->assertJsonPath('data.mixing.pending_since', fn ($value) => $value !== null);

        // Petugas menekan "Pengadukan Selesai" di web.
        $this->actingAs($user)
            ->postJson(route('cocopeat.mixing-done'))
            ->assertOk()
            ->assertJsonPath('mixing.required', false);

        $this->getJson('/api/cocopeat/config', $this->iotHeaders())
            ->assertJsonPath('data.mixing.required', false);

        $setting = CocopeatSetting::current();
        $this->assertNull($setting->mixing_pending_since);
        $this->assertNotNull($setting->mixing_acknowledged_at);
    }

    public function test_hydroponic_dosing_log_does_not_lock_cocopeat(): void
    {
        $this->postJson('/api/dosing/log', [
            'media' => 'hidroponik',
            'pump' => 'A',
            'source' => 'auto',
            'duration_seconds' => 2,
        ], $this->iotHeaders())->assertCreated();

        $this->getJson('/api/cocopeat/config', $this->iotHeaders())
            ->assertJsonPath('data.mixing.required', false);

        $this->getJson('/api/hydroponic/config', $this->iotHeaders())
            ->assertJsonPath('data.mixing.required', true);
    }

    public function test_cocopeat_mixing_hold_expires_so_plant_is_not_neglected(): void
    {
        // Tombol "Pengadukan Selesai" lupa ditekan lebih dari 30 menit.
        CocopeatSetting::current()->forceFill([
            'mixing_pending_since' => now()->subMinutes(31),
        ])->save();

        $this->getJson('/api/cocopeat/config', $this->iotHeaders())
            ->assertOk()
            ->assertJsonPath('data.mixing.required', false);

        // Pengadukan baru (masih dalam batas waktu) tetap menahan alat.
        CocopeatSetting::current()->forceFill([
            'mixing_pending_since' => now()->subMinutes(5),
        ])->save();

        $this->getJson('/api/cocopeat/config', $this->iotHeaders())
            ->assertJsonPath('data.mixing.required', true);
    }

    public function test_control_page_shows_mixing_confirmation_for_both_media(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('control.advanced'))
            ->assertOk()
            ->assertSee('Pengadukan Toren')
            ->assertSee('Pengadukan Tandon')
            ->assertSee('cocopeat/mixing-done', false)
            ->assertSee('hydroponic/mixing-done', false)
            ->assertSee('markCocopeatMixed', false)
            ->assertSee('markHydroMixed', false)
            // State pengadukan ikut ter-render sebagai JSON untuk JS panel web.
            ->assertSee('mixing: {"required":false', false);
    }
}
