<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plant_tasks', function (Blueprint $table) {
            $table->string('status')->default('todo')->after('frequency');
            $table->string('priority')->default('medium')->after('status');
        });

        DB::table('plant_tasks')
            ->whereNotNull('completed_at')
            ->update(['status' => 'completed']);
    }

    public function down(): void
    {
        Schema::table('plant_tasks', function (Blueprint $table) {
            $table->dropColumn(['status', 'priority']);
        });
    }
};
