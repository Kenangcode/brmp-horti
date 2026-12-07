<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hydroponic_settings', function (Blueprint $table) {
            $table->timestamp('started_at')->nullable()->after('is_running');
        });

        Schema::table('cocopeat_settings', function (Blueprint $table) {
            $table->timestamp('started_at')->nullable()->after('is_running');
        });

        DB::table('hydroponic_settings')
            ->where('is_running', true)
            ->whereNull('started_at')
            ->update(['started_at' => now()]);

        DB::table('cocopeat_settings')
            ->where('is_running', true)
            ->whereNull('started_at')
            ->update(['started_at' => now()]);
    }

    public function down(): void
    {
        Schema::table('hydroponic_settings', function (Blueprint $table) {
            $table->dropColumn('started_at');
        });

        Schema::table('cocopeat_settings', function (Blueprint $table) {
            $table->dropColumn('started_at');
        });
    }
};
