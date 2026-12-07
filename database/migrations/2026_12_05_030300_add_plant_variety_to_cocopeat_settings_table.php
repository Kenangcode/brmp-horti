<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cocopeat_settings', function (Blueprint $table) {
            $table->string('plant_variety', 50)->default('cabai_rawit')->after('mode');
        });
    }

    public function down(): void
    {
        Schema::table('cocopeat_settings', function (Blueprint $table) {
            $table->dropColumn('plant_variety');
        });
    }
};
