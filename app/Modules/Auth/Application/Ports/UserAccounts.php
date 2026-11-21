<?php

namespace App\Modules\Auth\Application\Ports;

/** Port penyimpanan akun untuk use case login (diimplementasikan di Infrastructure). */
interface UserAccounts
{
    /** Cari pengguna aktif berdasarkan NIM/NIP; null bila belum terdaftar atau nonaktif. */
    public function findActiveIdByNimNip(string $nimNip): ?int;

    /** Sinkron nama dan email dari SSO (profil tidak diubah manual di FilkomHub). */
    public function syncProfile(int $userId, SsoIdentity $identity): void;

    public function recordSession(int $userId, string $sessionId, int $lifetimeMinutes): void;

    public function endSession(string $sessionId): void;
}
