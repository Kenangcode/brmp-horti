<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    /**
     * Membuat akun admin dari ADMIN_NAME, ADMIN_EMAIL, dan ADMIN_PASSWORD.
     * Seeder dilewati jika environment belum diisi.
     */
    public function run(): void
    {
        $email = env('ADMIN_EMAIL');
        $password = env('ADMIN_PASSWORD');

        if (! $email || ! $password) {
            $this->command?->warn('ADMIN_EMAIL/ADMIN_PASSWORD belum diisi. Gunakan php artisan admin:create.');

            return;
        }

        if (strlen((string) $password) < 8) {
            $this->command?->warn('ADMIN_PASSWORD minimal 8 karakter. Akun admin tidak dibuat.');

            return;
        }

        $user = User::updateOrCreate(
            ['email' => strtolower((string) $email)],
            [
                'name' => env('ADMIN_NAME', 'Administrator'),
                'password' => Hash::make((string) $password),
                'role' => User::ROLE_ADMIN,
            ]
        );

        $user->forceFill(['email_verified_at' => now()])->save();

        $this->command?->info("Akun admin siap: {$user->email}");
    }
}
