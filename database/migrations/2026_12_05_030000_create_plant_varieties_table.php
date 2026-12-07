<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Daftar varietas tanaman yang dapat dipilih pada Kontrol Irigasi.
     */
    public function up(): void
    {
        Schema::create('plant_varieties', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 50)->unique();
            $table->string('name', 100);
            $table->string('latin_name', 150)->nullable();
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('setpoint_ppm')->default(1200);
            $table->unsignedSmallInteger('hysteresis_ppm')->default(50);
            $table->unsignedTinyInteger('dose_duration_seconds')->default(3);
            $table->timestamps();
        });

        // Preset awal yang sebelumnya menjadi satu-satunya pilihan di Kontrol Irigasi.
        DB::table('plant_varieties')->insert([
            'slug' => 'pakcoy',
            'name' => 'Pakcoy',
            'latin_name' => 'Brassica rapa var. chinensis',
            'description' => 'Sawi pakcoy hidroponik dengan target nutrisi 1.050-1.350 PPM.',
            'setpoint_ppm' => 1200,
            'hysteresis_ppm' => 50,
            'dose_duration_seconds' => 3,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('plant_varieties');
    }
};
