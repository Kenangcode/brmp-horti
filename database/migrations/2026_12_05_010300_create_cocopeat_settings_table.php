<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pengaturan kontrol irigasi Media Cocopeat (satu baris):
 * mode, jadwal penyiraman, pompa manual, dan threshold otomatis.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cocopeat_settings', function (Blueprint $table) {
            $table->id();
            $table->string('mode', 10)->default('auto');
            $table->boolean('schedule_enabled')->default(false);
            $table->string('schedule_type', 10)->default('interval');
            $table->unsignedInteger('schedule_interval_minutes')->nullable();
            $table->json('schedule_times')->nullable();
            $table->unsignedInteger('schedule_duration_seconds')->default(10);
            $table->unsignedTinyInteger('threshold_humidity')->default(40);
            $table->unsignedTinyInteger('threshold_temperature')->default(32);
            $table->string('pump_manual_state', 5)->default('off');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cocopeat_settings');
    }
};
