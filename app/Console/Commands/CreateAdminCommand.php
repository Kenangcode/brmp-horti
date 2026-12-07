<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class CreateAdminCommand extends Command
{
    protected $signature = 'admin:create
        {--name= : Nama admin}
        {--email= : Email admin}
        {--password= : Kata sandi admin minimal 8 karakter}';

    protected $description = 'Membuat atau mengubah akun admin untuk akses Kelola Web';

    public function handle(): int
    {
        $name = $this->option('name') ?: $this->ask('Nama admin', 'Administrator');
        $email = strtolower((string) ($this->option('email') ?: $this->ask('Email admin')));
        $password = $this->option('password');

        if (! $password) {
            $password = $this->secret('Kata sandi admin');
            $confirmation = $this->secret('Ulangi kata sandi admin');

            if ($password !== $confirmation) {
                $this->error('Konfirmasi kata sandi tidak sama.');

                return self::FAILURE;
            }
        }

        $validator = Validator::make([
            'name' => $name,
            'email' => $email,
            'password' => $password,
        ], [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $existing = User::where('email', $email)->first();

        if ($existing && ! $this->confirm("Akun {$email} sudah ada. Ubah menjadi admin dan reset kata sandi?", true)) {
            $this->info('Dibatalkan.');

            return self::SUCCESS;
        }

        $user = User::updateOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => Hash::make($password),
                'role' => User::ROLE_ADMIN,
            ]
        );

        $user->forceFill(['email_verified_at' => now()])->save();

        $this->info("Akun admin siap: {$user->email}");

        return self::SUCCESS;
    }
}
