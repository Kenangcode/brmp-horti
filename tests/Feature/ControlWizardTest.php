<?php

namespace Tests\Feature;

use App\Models\PlantVariety;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Halaman Pusat Kontrol versi wizard: 4 langkah dengan gatekeeper offline.
 */
class ControlWizardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_from_wizard(): void
    {
        $this->get(route('control'))->assertRedirect(route('login'));
    }

    public function test_wizard_shows_stepper_and_four_steps(): void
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
            ->assertSee('id="panel-4"', false)
            ->assertSee('Jadwal otomatis')
            ->assertSee('Pengadukan Selesai')
            // Navigasi hanya lewat stepper + footer (tidak ada tombol "Buka Langkah").
            ->assertDontSee('Buka Langkah 1')
            ->assertSee('Lanjut →')
            ->assertSee('Sebelumnya')
            // Footer berada di dalam halaman (bukan fixed) + ada mode demo untuk presentasi.
            ->assertDontSee('fixed bottom-0', false)
            ->assertSee('Mode demo')
            ->assertSee('id="demo-banner"', false);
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

    public function test_advanced_control_page_still_available(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('control.advanced'))
            ->assertOk()
            ->assertSee('Mode Operasi');
    }
}
