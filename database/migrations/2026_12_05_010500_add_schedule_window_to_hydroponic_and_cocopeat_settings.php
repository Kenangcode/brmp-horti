<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Rentang jam jadwal dosing/penyiraman (mis. 08:00 sampai 17:00 setiap 60 menit).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hydroponic_settings', function (Blueprint $table) {
            $table->string('schedule_start_time', 5)->nullable()->after('schedule_interval_minutes');
            $table->string('schedule_end_time', 5)->nullable()->after('schedule_start_time');
        });

        Schema::table('cocopeat_settings', function (Blueprint $table) {
            $table->string('schedule_start_time', 5)->nullable()->after('schedule_interval_minutes');
            $table->string('schedule_end_time', 5)->nullable()->after('schedule_start_time');
        });
    }

    public function down(): void
    {
        Schema::table('hydroponic_settings', function (Blueprint $table) {
            $table->dropColumn(['schedule_start_time', 'schedule_end_time']);
        });

        Schema::table('cocopeat_settings', function (Blueprint $table) {
            $table->dropColumn(['schedule_start_time', 'schedule_end_time']);
        });
    }
};
