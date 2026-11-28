<?php

namespace App\Core\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * Pengguna FilkomHub (schema core). Tidak menyimpan kata sandi:
 * autentikasi selalu lewat SSO (App\Core\Contracts\SsoProvider).
 *
 * Modul lain merujuk pengguna dengan user_id biasa (tanpa foreign key lintas schema).
 */
class User extends Authenticatable
{
    use HasFactory;

    protected $table = 'core.users';

    protected $fillable = ['nim_nip', 'name', 'email', 'role'];

    /** Tabel tidak punya kolom remember_token. */
    protected $rememberTokenName = '';

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    /** Nama peran yang mudah dibaca, untuk header. */
    public function roleLabel(): string
    {
        return config("filkomhub.roles.{$this->role}", $this->role);
    }

    /** Halaman awal setelah masuk, sesuai peran. */
    public function homeRoute(): string
    {
        return match ($this->role) {
            Role::ADMIN_FASILITAS => 'facility.dashboard',
            default => 'portal.dashboard',
        };
    }

    protected static function newFactory(): Factory
    {
        return UserFactory::new();
    }
}
