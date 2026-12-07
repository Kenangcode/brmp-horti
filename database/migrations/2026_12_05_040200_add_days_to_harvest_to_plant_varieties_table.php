<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plant_varieties', function (Blueprint $table) {
            $table->unsignedSmallInteger('days_to_harvest')->default(30)->after('dose_duration_seconds');
        });

        // Cabai rawit umumnya dipanen sekitar 90 HST.
        DB::table('plant_varieties')
            ->where('slug', 'cabai_rawit')
            ->update(['days_to_harvest' => 90]);
    }

    public function down(): void
    {
        Schema::table('plant_varieties', function (Blueprint $table) {
            $table->dropColumn('days_to_harvest');
        });
    }
};
