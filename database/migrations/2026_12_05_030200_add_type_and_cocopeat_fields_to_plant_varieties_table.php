<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plant_varieties', function (Blueprint $table) {
            $table->string('type', 20)->default('hidroponik')->after('slug');
            $table->unsignedTinyInteger('threshold_humidity')->nullable()->after('dose_duration_seconds');
            $table->unsignedTinyInteger('threshold_temperature')->nullable()->after('threshold_humidity');
        });

        if (! DB::table('plant_varieties')->where('slug', 'cabai_rawit')->exists()) {
            DB::table('plant_varieties')->insert([
                'slug' => 'cabai_rawit',
                'type' => 'cocopeat',
                'name' => 'Cabai Rawit',
                'latin_name' => 'Capsicum frutescens',
                'description' => 'Cabai rawit untuk media cocopeat dengan kelembapan dan suhu terkontrol.',
                'setpoint_ppm' => 1200,
                'hysteresis_ppm' => 50,
                'dose_duration_seconds' => 3,
                'threshold_humidity' => 40,
                'threshold_temperature' => 32,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('plant_varieties')->where('slug', 'cabai_rawit')->where('type', 'cocopeat')->delete();

        Schema::table('plant_varieties', function (Blueprint $table) {
            $table->dropColumn(['type', 'threshold_humidity', 'threshold_temperature']);
        });
    }
};
