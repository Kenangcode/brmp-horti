<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Mengganti nilai role lama:
 * - manajemen    -> admin
 * - tukang_kebun -> petugas_lapangan
 *
 * Data user yang sudah ada ikut dipindahkan tanpa kehilangan akun.
 */
return new class extends Migration
{
    public function up(): void
    {
        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'mysql') {
            // Longgarkan enum lama agar nilai role bisa diperbarui.
            DB::statement("ALTER TABLE users MODIFY role VARCHAR(32) NOT NULL DEFAULT 'petugas_lapangan'");
        }

        DB::table('users')->where('role', 'manajemen')->update(['role' => 'admin']);
        DB::table('users')->where('role', 'tukang_kebun')->update(['role' => 'petugas_lapangan']);

        if ($driver === 'mysql') {
            DB::statement("ALTER TABLE users MODIFY role ENUM('admin', 'petugas_lapangan') NOT NULL DEFAULT 'petugas_lapangan'");
        }
    }

    public function down(): void
    {
        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'mysql') {
            DB::statement("ALTER TABLE users MODIFY role VARCHAR(32) NOT NULL DEFAULT 'tukang_kebun'");
        }

        DB::table('users')->where('role', 'admin')->update(['role' => 'manajemen']);
        DB::table('users')->where('role', 'petugas_lapangan')->update(['role' => 'tukang_kebun']);

        if ($driver === 'mysql') {
            DB::statement("ALTER TABLE users MODIFY role ENUM('manajemen', 'tukang_kebun') NOT NULL DEFAULT 'tukang_kebun'");
        }
    }
};
