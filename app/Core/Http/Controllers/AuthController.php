<?php

namespace App\Core\Http\Controllers;

use App\Core\Contracts\SsoProvider;
use App\Core\Models\Role;
use App\Core\Models\User;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Alur masuk: halaman masuk -> SsoProvider -> callback -> halaman awal sesuai peran.
 */
class AuthController extends Controller
{
    public function __construct(private readonly SsoProvider $sso) {}

    public function home(Request $request): RedirectResponse
    {
        $user = $request->user();

        return redirect()->route($user ? $user->homeRoute() : 'login');
    }

    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function redirectToSso(): RedirectResponse
    {
        return redirect()->away($this->sso->redirectUrl());
    }

    /** Halaman pemilih akun, hanya untuk SSO dummy. */
    public function dummyPicker(): View
    {
        abort_unless(config('filkomhub.sso_driver') === 'dummy', 404);

        $users = User::query()->orderBy('name')->get()
            ->sortBy(fn (User $user) => array_search($user->role, Role::ALL, true))
            ->values();

        return view('auth.sso-dummy', ['users' => $users]);
    }

    public function callback(Request $request): RedirectResponse
    {
        $user = $this->sso->resolveUser($request);

        if ($user === null) {
            return redirect()->route('login')
                ->withErrors(['sso' => 'Akun SSO Anda belum terdaftar di FilkomHub. Hubungi PSIK FILKOM untuk pendaftaran.']);
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route($user->homeRoute()));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
