<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Menyimpan jenis tanaman yang dipilih pada mode otomatis
 * (saat ini hanya pakcoy, disiapkan agar mudah menambah tanaman lain).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hydroponic_settings', function (Blueprint $table) {
            $table->string('plant_type', 50)->default('pakcoy')->after('mode');
        });
    }

    public function down(): void
    {
        Schema::table('hydroponic_settings', function (Blueprint $table) {
            $table->dropColumn('plant_type');
        });
    }
};
