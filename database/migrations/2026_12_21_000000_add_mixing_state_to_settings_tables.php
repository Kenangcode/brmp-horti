<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Nutrisi AB mix diaduk manual oleh petugas setelah dosing, jadi alat harus
     * menahan irigasi/dosing otomatis sampai pengadukan dikonfirmasi dari web.
     * `dosing_logs.media` ditambahkan agar laporan dosing tahu masuk ke tandon
     * hidroponik atau toren cocopeat.
     */
    public function up(): void
    {
        foreach (['hydroponic_settings', 'cocopeat_settings'] as $table) {
            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->timestamp('mixing_pending_since')->nullable()->after('dose_duration_seconds');
                $blueprint->timestamp('mixing_acknowledged_at')->nullable()->after('mixing_pending_since');
            });
        }

        Schema::table('dosing_logs', function (Blueprint $table) {
            $table->string('media', 20)->default('hidroponik')->after('id')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('dosing_logs', function (Blueprint $table) {
            $table->dropColumn('media');
        });

        foreach (['hydroponic_settings', 'cocopeat_settings'] as $table) {
            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->dropColumn(['mixing_pending_since', 'mixing_acknowledged_at']);
            });
        }
    }
};
