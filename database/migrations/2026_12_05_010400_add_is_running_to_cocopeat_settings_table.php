<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Status operasi alat Media Cocopeat (jalan / berhenti), sama seperti hidroponik.
 * Pop up pengaturan otomatis hanya boleh dibuka saat alat berhenti.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cocopeat_settings', function (Blueprint $table) {
            $table->boolean('is_running')->default(false)->after('mode');
        });

        // Data lama: mode auto dianggap alat sedang berjalan.
        DB::table('cocopeat_settings')->where('mode', 'auto')->update(['is_running' => true]);
    }

    public function down(): void
    {
        Schema::table('cocopeat_settings', function (Blueprint $table) {
            $table->dropColumn('is_running');
        });
    }
};
