<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role', 'profile_photo_path'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /** Role dengan akses penuh, termasuk mengelola akun pengguna. */
    public const ROLE_ADMIN = 'admin';

    /** Role petugas lapangan: akses operasional (dosing, catatan & panen, riwayat). */
    public const ROLE_PETUGAS_LAPANGAN = 'petugas_lapangan';

    /** @var list<string> */
    public const ROLES = [self::ROLE_ADMIN, self::ROLE_PETUGAS_LAPANGAN];

    /**
     * Label tampilan untuk setiap role.
     *
     * @return array<string, string>
     */
    public static function roleLabels(): array
    {
        return [
            self::ROLE_ADMIN => 'Admin',
            self::ROLE_PETUGAS_LAPANGAN => 'Petugas Lapangan',
        ];
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * URL foto profil pengguna, atau null jika belum mengunggah foto.
     */
    public function profilePhotoUrl(): ?string
    {
        if (! $this->profile_photo_path) {
            return null;
        }

        return asset('storage/'.$this->profile_photo_path);
    }

    /**
     * Inisial nama untuk avatar fallback.
     */
    public function profileInitial(): string
    {
        return strtoupper(substr(trim((string) $this->name), 0, 1)) ?: 'U';
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isPetugasLapangan(): bool
    {
        return $this->role === self::ROLE_PETUGAS_LAPANGAN;
    }

    /**
     * Label role yang ramah dibaca (fallback untuk nilai role tak dikenal).
     */
    public function roleLabel(): string
    {
        return self::roleLabels()[$this->role]
            ?? ucfirst(str_replace('_', ' ', (string) $this->role));
    }
}
