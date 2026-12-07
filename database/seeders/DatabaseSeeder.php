<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed data awal aplikasi.
     *
     * Akun admin tidak memakai password default. Isi ADMIN_NAME, ADMIN_EMAIL,
     * dan ADMIN_PASSWORD di .env, atau jalankan php artisan admin:create.
     */
    public function run(): void
    {
        $this->call(AdminUserSeeder::class);
    }
}
