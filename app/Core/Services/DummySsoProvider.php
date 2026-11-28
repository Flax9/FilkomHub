<?php

namespace App\Core\Services;

use App\Core\Contracts\SsoProvider;
use App\Core\Models\User;
use Illuminate\Http\Request;

/**
 * SSO dummy untuk development: pengguna memilih salah satu akun seed, tanpa kata sandi.
 * Hanya boleh aktif bila config filkomhub.sso_driver = 'dummy'.
 */
class DummySsoProvider implements SsoProvider
{
    public function redirectUrl(): string
    {
        return route('sso.dummy');
    }

    public function resolveUser(Request $request): ?User
    {
        $userId = $request->integer('user_id');

        return $userId > 0 ? User::query()->find($userId) : null;
    }
}
