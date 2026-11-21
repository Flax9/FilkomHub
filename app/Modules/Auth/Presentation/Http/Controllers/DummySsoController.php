<?php

namespace App\Modules\Auth\Presentation\Http\Controllers;

use App\Modules\Auth\Infrastructure\Sso\DummySsoProvider;
use Illuminate\View\View;

/** Halaman "SSO UB (dummy)": pemilihan akun demo. Hanya aktif bila provider = dummy. */
final class DummySsoController
{
    public function __invoke(): View
    {
        abort_unless(config('filkomhub.integrations.sso_provider') === 'dummy', 404);

        $accounts = array_map(fn (array $a) => $a + [
            'url' => DummySsoProvider::callbackUrlFor($a['nim_nip']),
        ], DummySsoProvider::accounts());

        return view('auth::sso-dummy', ['accounts' => $accounts]);
    }
}
