<?php

namespace Tests\Feature;

use App\Models\CocopeatSetting;
use App\Models\HydroponicSetting;
use App\Models\PlantLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlantLogHarvestTest extends TestCase
{
    use RefreshDatabase;

    public function test_harvest_dates_are_stored_and_rendered(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('plant-log.store'), [
            'type' => 'hidroponik',
            'title' => 'Panen Perdana',
            'description' => 'Panen sawi pagoda.',
            'planted_at' => '2026-11-01',
            'harvested_at' => '2026-12-05',
        ])->assertRedirect();

        $log = PlantLog::where('title', 'Panen Perdana')->firstOrFail();

        $this->assertSame('2026-11-01', $log->planted_at->toDateString());
        $this->assertSame('2026-12-05', $log->harvested_at->toDateString());

        $this->actingAs($user)->get(route('plant-log'))
            ->assertOk()
            ->assertSee('Catatan & Panen')
            ->assertSee('Panen Perdana')
            ->assertSee('Panen 05 Dec 2026')
            ->assertSee('34 hari')
            ->assertSee('Panen tercatat');
    }

    public function test_cocopeat_harvest_dates_are_kept_without_morphology(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('plant-log.store'), [
            'type' => 'cocopeat',
            'title' => 'Panen Cocopeat',
            'description' => 'Panen pada media cocopeat.',
            'planted_at' => '2026-11-10',
            'harvested_at' => '2026-12-01',
            'tinggi_cm' => 99,
        ])->assertSessionDoesntHaveErrors();

        $log = PlantLog::where('title', 'Panen Cocopeat')->firstOrFail();

        $this->assertSame('2026-11-10', $log->planted_at->toDateString());
        $this->assertSame('2026-12-01', $log->harvested_at->toDateString());
        $this->assertNull($log->tinggi_cm);
    }

    public function test_harvest_month_summary_and_latest_harvest_are_rendered(): void
    {
        $user = User::factory()->create();

        PlantLog::create([
            'user_id' => $user->id,
            'type' => 'hidroponik',
            'title' => 'Panen bulan ini',
            'description' => 'Panen terbaru.',
            'planted_at' => now()->subMonthNoOverflow()->toDateString(),
            'harvested_at' => now()->toDateString(),
        ]);

        PlantLog::create([
            'user_id' => $user->id,
            'type' => 'cocopeat',
            'title' => 'Panen bulan lalu',
            'description' => 'Panen sebelumnya.',
            'harvested_at' => now()->subMonthNoOverflow()->toDateString(),
        ]);

        $this->actingAs($user)->get(route('plant-log'))
            ->assertOk()
            ->assertSee('Panen tercatat')
            ->assertSee('1 panen')
            ->assertSee('Panen terakhir')
            ->assertSee(now()->format('d M Y'));
    }

    public function test_harvest_date_cannot_precede_planting_date(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('plant-log.store'), [
            'type' => 'hidroponik',
            'title' => 'Tanggal tidak valid',
            'description' => 'Uji validasi tanggal.',
            'planted_at' => '2026-12-05',
            'harvested_at' => '2026-12-01',
        ])->assertSessionHasErrors('harvested_at');
    }

    public function test_harvest_action_stops_hydroponic_and_creates_plant_log(): void
    {
        $user = User::factory()->create();
        HydroponicSetting::current()->update([
            'mode' => 'auto',
            'is_running' => true,
            'plant_type' => 'pakcoy',
        ]);

        $this->actingAs($user)->postJson(route('plant-log.harvest'), [
            'type' => 'hidroponik',
            'harvested_at' => '2026-12-05',
            'notes' => 'Panen 1,2 kg dengan kondisi tanaman sehat.',
        ])
            ->assertOk()
            ->assertJsonPath('setting.mode', 'manual')
            ->assertJsonPath('setting.is_running', false);

        $log = PlantLog::latest('id')->firstOrFail();

        $this->assertSame('hidroponik', $log->type);
        $this->assertSame('Panen Pakcoy', $log->title);
        $this->assertSame('2026-12-05', $log->harvested_at->toDateString());
        $this->assertSame('Panen 1,2 kg dengan kondisi tanaman sehat.', $log->description);
    }

    public function test_harvest_always_stops_device_and_resets_session(): void
    {
        $user = User::factory()->create();
        HydroponicSetting::current()->update([
            'mode' => 'auto',
            'is_running' => true,
            'started_at' => now(),
            'plant_type' => 'pakcoy',
        ]);

        $this->actingAs($user)->postJson(route('plant-log.harvest'), [
            'type' => 'hidroponik',
            'harvested_at' => '2026-12-05',
            'stop_device' => false,
        ])
            ->assertOk()
            ->assertJsonPath('setting.mode', 'manual')
            ->assertJsonPath('setting.is_running', false)
            ->assertJsonPath('setting.started_at', null);

        $log = PlantLog::latest('id')->firstOrFail();

        $this->assertSame('Panen Pakcoy', $log->title);
        $this->assertSame('2026-12-05', $log->harvested_at->toDateString());
        $this->assertSame(
            'Panen dicatat dari panel Pusat Kontrol. Sesi tanam direset; nyalakan alat dan pilih tanaman kembali untuk memulai sesi baru.',
            $log->description
        );
    }

    public function test_harvest_action_stops_cocopeat_and_creates_plant_log(): void
    {
        $user = User::factory()->create();
        CocopeatSetting::current()->update([
            'mode' => 'auto',
            'is_running' => true,
            'pump_manual_state' => 'on',
        ]);

        $this->actingAs($user)->postJson(route('plant-log.harvest'), [
            'type' => 'cocopeat',
            'harvested_at' => '2026-12-05',
        ])
            ->assertOk()
            ->assertJsonPath('setting.mode', 'manual')
            ->assertJsonPath('setting.is_running', false)
            ->assertJsonPath('setting.pump_manual_state', 'off');

        $log = PlantLog::latest('id')->firstOrFail();

        $this->assertSame('cocopeat', $log->type);
        $this->assertSame('Panen Cabai Rawit', $log->title);
        $this->assertSame('2026-12-05', $log->harvested_at->toDateString());
        $this->assertSame('Panen dicatat dari panel Pusat Kontrol. Sesi tanam direset; nyalakan alat dan pilih tanaman kembali untuk memulai sesi baru.', $log->description);
    }
}
