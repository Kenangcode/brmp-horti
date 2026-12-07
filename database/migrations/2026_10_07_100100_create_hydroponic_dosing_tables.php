<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Pengaturan kontrol closed-loop (satu baris saja)
        Schema::create('hydroponic_settings', function (Blueprint $table) {
            $table->id();
            $table->string('mode', 10)->default('auto');        // auto | manual
            $table->unsignedInteger('setpoint_ppm')->default(1200);
            $table->unsignedInteger('hysteresis_ppm')->default(50);
            $table->unsignedTinyInteger('dose_duration_seconds')->default(3); // durasi per injeksi otomatis
            $table->timestamps();
        });

        // Antrian perintah dosing manual dari web, diambil (polling) oleh ESP32
        Schema::create('dosing_commands', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('pump', 2);                          // A | B | AB
            $table->unsignedTinyInteger('duration_seconds');    // 1-10 detik
            $table->string('status', 10)->default('pending')->index(); // pending | sent | done
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
        });

        // Riwayat injeksi nutrisi (otomatis & manual) untuk analisis response time
        Schema::create('dosing_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dosing_command_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('pump', 2);                          // A | B | AB
            $table->string('source', 10)->default('auto');      // auto | manual
            $table->float('duration_seconds');
            $table->float('volume_ml')->nullable();
            $table->float('ppm_before')->nullable();
            $table->float('ppm_after')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('dosing_logs');
        Schema::dropIfExists('dosing_commands');
        Schema::dropIfExists('hydroponic_settings');
    }
};
