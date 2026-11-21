<?php

namespace App\Modules\Auth\Infrastructure\Persistence;

use App\Modules\Auth\Application\Ports\SsoIdentity;
use App\Modules\Auth\Application\Ports\UserAccounts;
use App\Modules\Auth\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\DB;

final class EloquentUserAccounts implements UserAccounts
{
    public function findActiveIdByNimNip(string $nimNip): ?int
    {
        return User::query()->where('nim_nip', $nimNip)->where('status_aktif', true)->value('id');
    }

    public function syncProfile(int $userId, SsoIdentity $identity): void
    {
        User::query()->whereKey($userId)->update([
            'nama' => $identity->nama,
            'email' => $identity->email,
        ]);
    }

    public function recordSession(int $userId, string $sessionId, int $lifetimeMinutes): void
    {
        DB::connection('auth')->table('sessions')->updateOrInsert(
            ['session_id' => hash('sha256', $sessionId)],
            ['user_id' => $userId, 'last_activity' => now(), 'expires_at' => now()->addMinutes($lifetimeMinutes)],
        );
    }

    public function endSession(string $sessionId): void
    {
        DB::connection('auth')->table('sessions')
            ->where('session_id', hash('sha256', $sessionId))
            ->update(['expires_at' => now()]);
    }
}
