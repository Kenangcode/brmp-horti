<?php

namespace Tests\Feature;

use App\Models\CocopeatSetting;
use App\Models\HydroponicSetting;
use App\Models\PlantVariety;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PlantVarietyManagementTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    public function test_admin_can_view_kelola_web_and_variety_page(): void
    {
        $this->actingAs($this->admin())
            ->get('/admin')
            ->assertOk()
            ->assertSee('Kelola Web')
            ->assertSee('Kelola Pengguna')
            ->assertSee('Varietas Tanaman')
            ->assertSee('Pakcoy')
            ->assertSee('Cabai Rawit');
    }

    public function test_petugas_lapangan_cannot_access_admin_area(): void
    {
        $petugas = User::factory()->petugasLapangan()->create();

        $this->actingAs($petugas)->get('/admin')->assertForbidden();
        $this->actingAs($petugas)->get('/admin/plant-varieties')->assertForbidden();
    }

    public function test_admin_can_add_variety_and_it_appears_in_control(): void
    {
        Storage::fake('public');
        $admin = $this->admin();

        $this->actingAs($admin)->post('/admin/plant-varieties', [
            'name' => 'Selada Keriting',
            'latin_name' => 'Lactuca sativa',
            'description' => 'Selada dengan daun keriting untuk hidroponik.',
            'image' => UploadedFile::fake()->image('selada.jpg'),
            'setpoint_ppm' => 900,
            'hysteresis_ppm' => 40,
            'dose_duration_seconds' => 4,
            'threshold_humidity' => 45,
            'threshold_temperature' => 30,
        ])->assertRedirect(route('admin.index'));

        $this->assertDatabaseHas('plant_varieties', [
            'slug' => 'selada_keriting',
            'name' => 'Selada Keriting',
            'setpoint_ppm' => 900,
            'threshold_humidity' => 45,
        ]);

        $variety = PlantVariety::where('slug', 'selada_keriting')->firstOrFail();
        $this->assertNotNull($variety->image_path);
        Storage::disk('public')->assertExists($variety->image_path);

        $this->actingAs($admin)->get('/control/advanced')
            ->assertOk()
            ->assertSee('Selada Keriting');

        $this->actingAs($admin)->postJson(route('hydroponic.settings'), [
            'mode' => 'auto',
            'plant_type' => 'selada_keriting',
            'is_running' => true,
        ])
            ->assertOk()
            ->assertJsonPath('setting.plant_type', 'selada_keriting')
            ->assertJsonPath('plant_label', 'Selada Keriting');
    }

    public function test_admin_can_update_and_delete_unused_variety(): void
    {
        $admin = $this->admin();
        $variety = PlantVariety::create([
            'slug' => 'selada_keriting',
            'name' => 'Selada Keriting',
            'latin_name' => 'Lactuca sativa',
            'description' => 'Deskripsi awal.',
            'setpoint_ppm' => 900,
            'hysteresis_ppm' => 40,
            'dose_duration_seconds' => 4,
            'threshold_humidity' => 45,
            'threshold_temperature' => 30,
        ]);

        $this->actingAs($admin)->patch(route('admin.plant-varieties.update', $variety), [
            'name' => 'Selada Keriting Baru',
            'latin_name' => 'Lactuca sativa',
            'description' => 'Deskripsi baru.',
            'setpoint_ppm' => 950,
            'hysteresis_ppm' => 45,
            'dose_duration_seconds' => 5,
            'threshold_humidity' => 50,
            'threshold_temperature' => 29,
        ])->assertRedirect(route('admin.index'));

        $this->assertDatabaseHas('plant_varieties', [
            'id' => $variety->id,
            'slug' => 'selada_keriting',
            'name' => 'Selada Keriting Baru',
            'setpoint_ppm' => 950,
            'threshold_temperature' => 29,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.plant-varieties.destroy', $variety))
            ->assertRedirect(route('admin.index'));

        $this->assertDatabaseMissing('plant_varieties', ['id' => $variety->id]);
    }

    public function test_active_hydroponic_variety_is_deleted_and_setting_reassigned_even_when_running(): void
    {
        $admin = $this->admin();
        $pakcoy = PlantVariety::where('slug', 'pakcoy')->firstOrFail();

        HydroponicSetting::current()->update(['plant_type' => 'pakcoy', 'is_running' => true]);

        $this->actingAs($admin)
            ->delete(route('admin.plant-varieties.destroy', $pakcoy))
            ->assertRedirect(route('admin.index'));

        $this->assertDatabaseMissing('plant_varieties', ['id' => $pakcoy->id]);
        $this->assertNotSame('pakcoy', HydroponicSetting::current()->plant_type);
        $this->assertDatabaseHas('plant_varieties', [
            'slug' => HydroponicSetting::current()->plant_type,
        ]);
    }

    public function test_one_variety_can_be_used_for_hydroponic_and_cocopeat(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertSee('Varietas Tanaman')
            ->assertSee('Cabai Rawit')
            ->assertSee('Kelembapan minimum');

        $this->actingAs($admin)->post('/admin/plant-varieties', [
            'name' => 'Tomat Cherry',
            'latin_name' => 'Solanum lycopersicum',
            'description' => 'Tomat cherry untuk dua media tanam.',
            'setpoint_ppm' => 1050,
            'hysteresis_ppm' => 55,
            'dose_duration_seconds' => 4,
            'threshold_humidity' => 45,
            'threshold_temperature' => 31,
        ])->assertRedirect(route('admin.index'));

        $this->assertDatabaseHas('plant_varieties', [
            'slug' => 'tomat_cherry',
            'threshold_humidity' => 45,
            'threshold_temperature' => 31,
            'setpoint_ppm' => 1050,
        ]);

        $this->actingAs($admin)->get('/control/advanced')
            ->assertOk()
            ->assertSee('coco-plant-select', false)
            ->assertSee('Tomat Cherry');

        $this->actingAs($admin)->postJson(route('cocopeat.settings'), [
            'mode' => 'auto',
            'plant_variety' => 'tomat_cherry',
            'is_running' => true,
        ])
            ->assertOk()
            ->assertJsonPath('setting.plant_variety', 'tomat_cherry');

        $this->actingAs($admin)->postJson(route('hydroponic.settings'), [
            'mode' => 'auto',
            'plant_type' => 'tomat_cherry',
            'is_running' => true,
        ])
            ->assertOk()
            ->assertJsonPath('setting.plant_type', 'tomat_cherry');
    }

    public function test_active_cocopeat_variety_is_deleted_and_setting_reassigned(): void
    {
        $admin = $this->admin();
        $cabai = PlantVariety::where('slug', 'cabai_rawit')->firstOrFail();

        CocopeatSetting::current()->update(['plant_variety' => 'cabai_rawit', 'is_running' => true]);

        $this->actingAs($admin)
            ->delete(route('admin.plant-varieties.destroy', $cabai))
            ->assertRedirect(route('admin.index'));

        $this->assertDatabaseMissing('plant_varieties', ['id' => $cabai->id]);
        $this->assertNotSame('cabai_rawit', CocopeatSetting::current()->plant_variety);
        $this->assertDatabaseHas('plant_varieties', [
            'slug' => CocopeatSetting::current()->plant_variety,
        ]);
    }

    public function test_active_variety_can_be_deleted_when_device_is_stopped_and_setting_is_reassigned(): void
    {
        $admin = $this->admin();
        $pakcoy = PlantVariety::where('slug', 'pakcoy')->firstOrFail();

        HydroponicSetting::current()->update([
            'plant_type' => 'pakcoy',
            'is_running' => false,
            'mode' => 'manual',
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.plant-varieties.destroy', $pakcoy))
            ->assertRedirect(route('admin.index'));

        $this->assertDatabaseMissing('plant_varieties', ['id' => $pakcoy->id]);

        $this->assertNotSame('pakcoy', HydroponicSetting::current()->plant_type);
        $this->assertDatabaseHas('plant_varieties', [
            'slug' => HydroponicSetting::current()->plant_type,
        ]);
    }
}
