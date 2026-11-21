<?php

namespace App\Modules\Auth\Infrastructure\Persistence\Models;

use Illuminate\Auth\Authenticatable as AuthenticatableTrait;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * auth.users: profil hasil sinkron SSO dan sistem akademik, tanpa kata sandi.
 */
class User extends Model implements Authenticatable
{
    use AuthenticatableTrait;

    protected $connection = 'auth';

    protected $table = 'users';

    protected $fillable = ['nim_nip', 'nama', 'email', 'prodi', 'angkatan', 'status_aktif'];

    protected function casts(): array
    {
        return [
            'angkatan' => 'integer',
            'status_aktif' => 'boolean',
        ];
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'user_roles')->withPivot('unit_id');
    }

    /** Tidak ada kata sandi dan remember token; login hanya lewat SSO. */
    public function getAuthPassword(): string
    {
        return '';
    }

    public function getRememberTokenName(): string
    {
        return '';
    }
}
