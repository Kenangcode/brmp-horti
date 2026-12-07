<?php

namespace Tests\Feature;

use App\Models\PlantLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlantLogPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_plant_log_page_is_compact_and_has_no_tip_box(): void
    {
        $user = User::factory()->create();

        PlantLog::create([
            'user_id' => $user->id,
            'type' => 'hidroponik',
            'title' => 'Pemupukan NPK',
            'description' => 'Pemberian nutrisi A dan B dengan PPM 1200.',
            'tinggi_cm' => 18.5,
            'jumlah_daun' => 8,
        ]);

        PlantLog::create([
            'user_id' => $user->id,
            'type' => 'cocopeat',
            'title' => 'Penyiraman media',
            'description' => 'Media cocopeat disiram hingga lembap.',
        ]);

        $this->actingAs($user)
            ->get('/plant-log')
            ->assertOk()
            ->assertSee('Ringkasan Catatan')
            ->assertSee('Hidroponik')
            ->assertSee('Media Cocopeat')
            ->assertSee('Pemupukan NPK')
            ->assertSee('Penyiraman media')
            ->assertDontSee('Tip:');
    }

    public function test_plant_log_shows_profile_photo_of_note_author(): void
    {
        $user = User::factory()->create([
            'name' => 'Petugas Foto',
            'profile_photo_path' => 'profile-photos/petugas.jpg',
        ]);

        PlantLog::create([
            'user_id' => $user->id,
            'type' => 'hidroponik',
            'title' => 'Catatan dengan foto',
            'description' => 'Catatan oleh petugas yang memiliki foto profil.',
        ]);

        $this->actingAs($user)
            ->get('/plant-log')
            ->assertOk()
            ->assertSee('Catatan dengan foto')
            ->assertSee('Petugas Foto')
            ->assertSee(asset('storage/profile-photos/petugas.jpg'), false)
            ->assertSee('Foto profil Petugas Foto', false);
    }

}