<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Jadwal dosing AB Mix pada mode otomatis:
 * - interval menit/jam, atau daftar jam tertentu;
 * - durasi pompa untuk setiap jadwal.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hydroponic_settings', function (Blueprint $table) {
            $table->boolean('schedule_enabled')->default(false)->after('is_running');
            $table->string('schedule_type', 10)->default('interval')->after('schedule_enabled');
            $table->unsignedInteger('schedule_interval_minutes')->nullable()->after('schedule_type');
            $table->json('schedule_times')->nullable()->after('schedule_interval_minutes');
            $table->unsignedSmallInteger('schedule_duration_seconds')->default(3)->after('schedule_times');
        });
    }

    public function down(): void
    {
        Schema::table('hydroponic_settings', function (Blueprint $table) {
            $table->dropColumn([
                'schedule_enabled',
                'schedule_type',
                'schedule_interval_minutes',
                'schedule_times',
                'schedule_duration_seconds',
            ]);
        });
    }
};
