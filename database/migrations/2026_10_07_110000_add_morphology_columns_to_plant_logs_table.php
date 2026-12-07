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
        Schema::table('plant_logs', function (Blueprint $table) {
            // Morfologi sawi pagoda (opsional, diisi mingguan & saat panen)
            $table->float('tinggi_cm')->nullable();
            $table->unsignedSmallInteger('jumlah_daun')->nullable();
            $table->float('diameter_tajuk_cm')->nullable();
            $table->float('berat_segar_g')->nullable();
            $table->float('berat_kering_g')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('plant_logs', function (Blueprint $table) {
            $table->dropColumn(['tinggi_cm', 'jumlah_daun', 'diameter_tajuk_cm', 'berat_segar_g', 'berat_kering_g']);
        });
    }
};
