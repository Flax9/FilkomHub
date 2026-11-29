<?php

namespace App\Core\Contracts;

use App\Core\Models\User;
use Illuminate\Http\Request;

/**
 * Penyedia login SSO.
 *
 * Implementasi saat ini: App\Core\Services\DummySsoProvider (pilih akun seed, tanpa kata sandi).
 * Nanti diganti adapter SSO UB asli tanpa mengubah controller: cukup ubah binding
 * di AppServiceProvider (lihat config filkomhub.sso_driver).
 */
interface SsoProvider
{
    /**
     * URL tujuan saat pengguna menekan "Masuk dengan SSO UB".
     *
     * @throws SsoUnavailable bila layanan SSO tidak dapat dihubungi
     */
    public function redirectUrl(): string;

    /**
     * Membaca hasil SSO dari request callback dan mengembalikan pengguna FilkomHub yang
     * terdaftar, atau null bila identitas tidak dikenal.
     */
    public function resolveUser(Request $request): ?User;
}
