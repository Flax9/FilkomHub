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
 *
 * @property int $id
 * @property string $nim_nip
 * @property string $name
 * @property string $email
 * @property string $role
 * @property string|null $unit
 */
class User extends Authenticatable
{
    use HasFactory;

    protected $table = 'core.users';

    protected $fillable = ['nim_nip', 'name', 'email', 'role', 'unit'];

    /** Tabel tidak punya kolom remember_token. */
    protected $rememberTokenName = '';

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    /** Nama unit kerja, atau null bila pengguna tidak terikat unit. */
    public function unitLabel(): ?string
    {
        return $this->unit ? config("filkomhub.units.{$this->unit}", $this->unit) : null;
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
            Role::ADMIN_FASILITAS, Role::PETUGAS_KEAMANAN, Role::PETUGAS_PEMELIHARAAN => 'facility.dashboard',
            Role::STAF_ULT => 'advisor.portfolio.verification',
            Role::STAF_AKADEMIK => 'advisor.regulation',
            default => 'portal.dashboard',
        };
    }

    protected static function newFactory(): Factory
    {
        return UserFactory::new();
    }
}
