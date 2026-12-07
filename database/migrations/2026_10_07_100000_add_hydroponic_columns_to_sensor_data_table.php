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
        Schema::table('sensor_data', function (Blueprint $table) {
            // Jenis lahan: baris lama (sensor tanah) otomatis dianggap cocopeat
            $table->string('type', 20)->default('cocopeat')->after('id')->index();

            // Kolom khusus hidroponik DFT
            $table->float('tds_ppm')->nullable();          // Sensor TDS SEN0244 (PPM)
            $table->float('suhu_air')->nullable();         // Sensor DS18B20 (°C)
            $table->boolean('dosing_a_aktif')->default(false); // Status Dosing Pump A
            $table->boolean('dosing_b_aktif')->default(false); // Status Dosing Pump B

            // Kolom sensor tanah tidak dipakai hidroponik, jadi harus boleh kosong
            $table->float('suhu_tanah')->nullable()->change();
            $table->float('kelembapan_tanah')->nullable()->change();
            $table->float('ph_tanah')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Baris hidroponik tidak punya data tanah, hapus agar kolom bisa dikembalikan NOT NULL
        \Illuminate\Support\Facades\DB::table('sensor_data')->where('type', 'hidroponik')->delete();

        Schema::table('sensor_data', function (Blueprint $table) {
            $table->float('suhu_tanah')->nullable(false)->change();
            $table->float('kelembapan_tanah')->nullable(false)->change();
            $table->float('ph_tanah')->nullable(false)->change();
        });

        Schema::table('sensor_data', function (Blueprint $table) {
            $table->dropIndex(['type']);
            $table->dropColumn(['type', 'tds_ppm', 'suhu_air', 'dosing_a_aktif', 'dosing_b_aktif']);
        });
    }
};
