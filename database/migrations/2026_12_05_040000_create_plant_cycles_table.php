<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plant_cycles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('plant_variety_id')->nullable()->constrained('plant_varieties')->nullOnDelete();
            $table->string('name', 120);
            $table->string('media', 20)->default('hidroponik');
            $table->date('planted_at');
            $table->date('estimated_harvest_at')->nullable();
            $table->unsignedSmallInteger('harvest_age_days')->default(30);
            $table->string('status', 20)->default('active');
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plant_cycles');
    }
};
