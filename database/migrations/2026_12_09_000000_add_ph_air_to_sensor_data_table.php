<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambah kolom pH air untuk pembacaan hidroponik (sensor pH, menggantikan suhu air).
     */
    public function up(): void
    {
        Schema::table('sensor_data', function (Blueprint $table) {
            $table->float('ph_air')->nullable()->after('suhu_air');
        });
    }

    public function down(): void
    {
        Schema::table('sensor_data', function (Blueprint $table) {
            $table->dropColumn('ph_air');
        });
    }
};
