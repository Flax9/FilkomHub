<?php

namespace App\Modules\Auth\Presentation\Http\Controllers;

use App\Modules\Auth\Contracts\IdentityContract;
use App\Modules\Auth\Domain\HomeRoute;
use Illuminate\Http\RedirectResponse;

/** "/" mengarahkan ke halaman awal sesuai peran utama (Bagian F.2). */
final class HomeController
{
    public function __invoke(IdentityContract $identity): RedirectResponse
    {
        $me = $identity->current();

        return $me === null
            ? redirect()->route('login')
            : redirect()->route(HomeRoute::for($me->roles));
    }
}
