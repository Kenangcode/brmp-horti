<?php

namespace Tests\Feature;

use App\Models\PlantLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlantLogMorphologyTest extends TestCase
{
    use RefreshDatabase;

    public function test_hydroponic_log_stores_morphology_and_renders(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('plant-log.store'), [
            'type' => 'hidroponik', 'title' => 'Ukur minggu 1', 'description' => 'Pengukuran rutin',
            'tinggi_cm' => 12.5, 'jumlah_daun' => 6, 'diameter_tajuk_cm' => 15,
            'berat_segar_g' => 80.25, 'berat_kering_g' => 6.1,
        ])->assertRedirect();

        $this->assertDatabaseHas('plant_logs', ['title' => 'Ukur minggu 1', 'tinggi_cm' => 12.5, 'jumlah_daun' => 6, 'berat_kering_g' => 6.1]);

        $this->actingAs($user)->get(route('plant-log'))->assertOk()->assertSee('Tinggi 12.5 cm')->assertSee('6 helai daun');
    }

    public function test_morphology_is_optional_and_ignored_for_cocopeat(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('plant-log.store'), [
            'type' => 'hidroponik', 'title' => 'Tanpa ukur', 'description' => 'Catatan biasa',
        ])->assertSessionDoesntHaveErrors();

        $this->actingAs($user)->post(route('plant-log.store'), [
            'type' => 'cocopeat', 'title' => 'Cocopeat', 'description' => 'x', 'tinggi_cm' => 99,
        ])->assertSessionDoesntHaveErrors();

        $this->assertNull(PlantLog::where('title', 'Tanpa ukur')->first()->tinggi_cm);
        $this->assertNull(PlantLog::where('title', 'Cocopeat')->first()->tinggi_cm);
    }

    public function test_morphology_values_are_validated(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('plant-log.store'), [
            'type' => 'hidroponik', 'title' => 'x', 'description' => 'x', 'tinggi_cm' => -5, 'jumlah_daun' => 'abc',
        ])->assertSessionHasErrors(['tinggi_cm', 'jumlah_daun']);
    }
}
