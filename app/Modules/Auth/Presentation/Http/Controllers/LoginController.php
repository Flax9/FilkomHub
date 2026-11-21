<?php

namespace App\Modules\Auth\Presentation\Http\Controllers;

use App\Modules\Auth\Application\Exceptions\AccountNotRegistered;
use App\Modules\Auth\Application\Exceptions\SsoUnavailable;
use App\Modules\Auth\Application\LoginWithSso;
use App\Modules\Auth\Application\Ports\SsoProvider;
use App\Modules\Auth\Application\Ports\UserAccounts;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

final class LoginController
{
    public function show(): View
    {
        return view('auth::login');
    }

    public function redirect(SsoProvider $sso): RedirectResponse
    {
        return redirect()->away($sso->redirectUrl());
    }

    public function callback(Request $request, SsoProvider $sso, LoginWithSso $login, UserAccounts $accounts): RedirectResponse
    {
        try {
            $userId = $login->handle($sso->identityFromCallback($request));
        } catch (SsoUnavailable) {
            return redirect()->route('login')->with('sso_error', 'Layanan SSO UB sedang tidak tersedia. Coba lagi beberapa menit lagi.');
        } catch (AccountNotRegistered) {
            return redirect()->route('login')->with('sso_error', 'Akun SSO Anda belum terdaftar atau tidak aktif di FilkomHub. Hubungi Admin Portal.');
        }

        Auth::loginUsingId($userId);
        $request->session()->regenerate();
        $accounts->recordSession($userId, $request->session()->getId(), (int) config('session.lifetime'));

        return redirect()->intended(route('home'));
    }

    public function logout(Request $request, UserAccounts $accounts): RedirectResponse
    {
        $accounts->endSession($request->session()->getId());
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
