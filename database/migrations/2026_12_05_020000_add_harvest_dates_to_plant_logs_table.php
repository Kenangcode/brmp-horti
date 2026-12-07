<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambahkan tanggal tanam dan tanggal panen pada catatan tanaman.
     */
    public function up(): void
    {
        Schema::table('plant_logs', function (Blueprint $table) {
            $table->date('planted_at')->nullable();
            $table->date('harvested_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('plant_logs', function (Blueprint $table) {
            $table->dropColumn(['planted_at', 'harvested_at']);
        });
    }
};
