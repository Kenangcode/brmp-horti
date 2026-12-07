<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Satu varietas dipakai untuk dua media; lengkapi preset yang masih kosong.
        DB::table('plant_varieties')
            ->whereNull('threshold_humidity')
            ->update(['threshold_humidity' => 40]);

        DB::table('plant_varieties')
            ->whereNull('threshold_temperature')
            ->update(['threshold_temperature' => 32]);

        Schema::table('plant_varieties', function (Blueprint $table) {
            $table->dropColumn('type');
        });
    }

    public function down(): void
    {
        Schema::table('plant_varieties', function (Blueprint $table) {
            $table->string('type', 20)->default('hidroponik')->after('slug');
        });

        DB::table('plant_varieties')
            ->where('slug', 'cabai_rawit')
            ->update(['type' => 'cocopeat']);
    }
};
