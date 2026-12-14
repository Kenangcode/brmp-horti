<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Antrian perintah dosing kini dipakai dua media (hidroponik & cocopeat),
     * dan cocopeat membutuhkan parameter nutrisi closed-loop (TDS toren).
     */
    public function up(): void
    {
        Schema::table('dosing_commands', function (Blueprint $table) {
            $table->string('media', 20)->default('hidroponik')->after('id')->index();
        });

        Schema::table('cocopeat_settings', function (Blueprint $table) {
            $table->unsignedInteger('setpoint_ppm')->default(1000)->after('pump_manual_state');
            $table->unsignedInteger('hysteresis_ppm')->default(50)->after('setpoint_ppm');
            $table->unsignedTinyInteger('dose_duration_seconds')->default(3)->after('hysteresis_ppm');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('cocopeat_settings', function (Blueprint $table) {
            $table->dropColumn(['setpoint_ppm', 'hysteresis_ppm', 'dose_duration_seconds']);
        });

        Schema::table('dosing_commands', function (Blueprint $table) {
            $table->dropColumn('media');
        });
    }
};
