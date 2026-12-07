<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Menyimpan status operasi alat (sedang jalan / berhenti).
 * Pop up pengaturan mode otomatis hanya boleh dibuka saat alat berhenti.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hydroponic_settings', function (Blueprint $table) {
            $table->boolean('is_running')->default(false)->after('plant_type');
        });

        // Data lama: mode auto dianggap alat sedang berjalan.
        DB::table('hydroponic_settings')->where('mode', 'auto')->update(['is_running' => true]);
    }

    public function down(): void
    {
        Schema::table('hydroponic_settings', function (Blueprint $table) {
            $table->dropColumn('is_running');
        });
    }
};
