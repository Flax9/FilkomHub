<?php

namespace App\Modules\Auth\Application\Ports;

use App\Modules\Auth\Application\Exceptions\SsoUnavailable;
use Illuminate\Http\Request;

/**
 * Port penyedia SSO (PLT-CON-02). Rilis ini memakai DummySsoProvider; provider
 * OIDC/SAML asli (mis. lewat Laravel Socialite) cukup mengimplementasikan port ini
 * tanpa mengubah modul lain.
 */
interface SsoProvider
{
    /** URL tujuan ketika pengguna menekan "Masuk dengan SSO UB". */
    public function redirectUrl(): string;

    /**
     * Mengubah request callback menjadi identitas terverifikasi.
     *
     * @throws SsoUnavailable
     */
    public function identityFromCallback(Request $request): SsoIdentity;
}
