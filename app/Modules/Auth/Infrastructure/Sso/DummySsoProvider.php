<?php

namespace App\Modules\Auth\Infrastructure\Sso;

use App\Modules\Auth\Application\Exceptions\SsoUnavailable;
use App\Modules\Auth\Application\Ports\SsoIdentity;
use App\Modules\Auth\Application\Ports\SsoProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

/**
 * Penyedia SSO tiruan. Alurnya meniru SSO asli (redirect lalu callback), tetapi
 * halaman "SSO" hanya berisi pemilihan akun demo tanpa kata sandi, supaya tidak
 * meniru halaman autentikasi resmi UB (Bagian F.7).
 *
 * Callback ditandatangani (signed URL) agar parameter akun tidak bisa dipalsukan.
 */
final class DummySsoProvider implements SsoProvider
{
    /** @return list<array<string, mixed>> */
    public static function accounts(): array
    {
        return require __DIR__.'/demo-accounts.php';
    }

    public function redirectUrl(): string
    {
        return route('auth.sso.dummy');
    }

    /** URL callback bertanda tangan untuk satu akun demo, berlaku 5 menit. */
    public static function callbackUrlFor(string $nimNip): string
    {
        return URL::temporarySignedRoute('auth.sso.callback', now()->addMinutes(5), ['account' => $nimNip]);
    }

    public function identityFromCallback(Request $request): SsoIdentity
    {
        if (! $request->hasValidSignature()) {
            throw new SsoUnavailable('Tanda tangan callback SSO tidak valid atau kedaluwarsa.');
        }

        $account = collect(self::accounts())->firstWhere('nim_nip', (string) $request->query('account'));

        if ($account === null) {
            throw new SsoUnavailable('Akun tidak dikenal oleh SSO.');
        }

        return new SsoIdentity($account['nim_nip'], $account['nama'], $account['email']);
    }
}
