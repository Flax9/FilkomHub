<?php

namespace App\Modules\Auth\Application;

use App\Modules\Auth\Application\Exceptions\AccountNotRegistered;
use App\Modules\Auth\Application\Ports\SsoIdentity;
use App\Modules\Auth\Application\Ports\UserAccounts;
use App\Shared\Audit\AuditTrail;

/**
 * Use case login SSO (Bagian E §4.1; FAC-F-16, ADV-F-01, PLT-NF-03).
 * Mengembalikan user_id; controller yang membuat sesi Laravel.
 */
final class LoginWithSso
{
    public function __construct(private readonly UserAccounts $accounts) {}

    /** @throws AccountNotRegistered */
    public function handle(SsoIdentity $identity): int
    {
        $userId = $this->accounts->findActiveIdByNimNip($identity->nimNip);

        if ($userId === null) {
            AuditTrail::record('auth', null, 'login_ditolak', 'nim_nip:'.$identity->nimNip);

            throw new AccountNotRegistered($identity->nimNip);
        }

        $this->accounts->syncProfile($userId, $identity);
        AuditTrail::record('auth', $userId, 'login', 'users:'.$userId);

        return $userId;
    }
}
