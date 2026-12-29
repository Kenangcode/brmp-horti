<?php

namespace Tests\Feature;

use App\Models\PlantVariety;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Halaman Pusat Kontrol versi wizard: 3 langkah (Nyalakan Alat -> Parameter -> Aktuator).
 */
class ControlWizardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_from_wizard(): void
    {
        $this->get(route('control'))->assertRedirect(route('login'));
    }

    public function test_wizard_shows_stepper_and_three_steps(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('control'))
            ->assertOk()
            ->assertSee('Pusat Kontrol')
            ->assertSee('Hidroponik DFT')
            ->assertSee('Irigasi Tetes Cocopeat')
            ->assertSee('id="stepper"', false)
            ->assertSee('id="panel-1"', false)
            ->assertSee('id="panel-2"', false)
            ->assertSee('id="panel-3"', false)
            ->assertDontSee('id="panel-4"', false)
            // Langkah 1 sekaligus memilih tanaman dan menyalakan alat.
            ->assertSee('Nyalakan Alat')
            ->assertSee('id="plant-grid"', false)
            ->assertDontSee('Simpan Varietas')
            ->assertSee('Jadwal otomatis')
            ->assertSee('Pengadukan Selesai')
            // Navigasi hanya lewat stepper + footer (tidak ada tombol "Buka Langkah").
            ->assertDontSee('Buka Langkah 1')
            ->assertSee('Lanjut →')
            ->assertSee('Sebelumnya');
    }

    public function test_wizard_lists_plant_varieties(): void
    {
        PlantVariety::create([
            'slug' => 'pakcoy-uji',
            'name' => 'Pakcoy Uji',
            'setpoint_ppm' => 1050,
            'hysteresis_ppm' => 50,
            'threshold_humidity' => 60,
            'threshold_temperature' => 30,
        ]);

        $this->actingAs(User::factory()->create())
            ->get(route('control'))
            ->assertOk()
            ->assertSee('Pakcoy Uji')
            ->assertSee('data-plant="pakcoy-uji"', false);
    }

    public function test_legacy_control_url_redirects_to_wizard(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/control/advanced')
            ->assertRedirect(route('control'));
    }
}
