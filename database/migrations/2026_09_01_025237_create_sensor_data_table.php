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
        Schema::create('sensor_data', function (Blueprint $table) {
            $table->id();
            $table->float('suhu_tanah');       // Suhu dalam derajat Celcius
            $table->float('kelembapan_tanah'); // Persentase kelembapan
            $table->float('ph_tanah');         // Nilai pH/Nutrisi tanah
            $table->boolean('pompa_aktif')->default(false); // Status sprinkle/irigasi
            $table->timestamps(); // Otomatis membuat kolom created_at & updated_at
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sensor_data');
    }
};