<?php

namespace App\Core\Http\Controllers;

use App\Core\Contracts\RoomSnapshotProvider;
use App\Core\Contracts\SsoProvider;
use App\Core\Contracts\SsoUnavailable;
use App\Core\Contracts\UpcomingEventProvider;
use App\Core\Models\Role;
use App\Core\Models\User;
use App\Core\Services\DummySsoProvider;
use App\Http\Controllers\Controller;
use Carbon\CarbonImmutable;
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

    public function showLogin(Request $request): View
    {
        $now = CarbonImmutable::now();

        return view('auth.login', [
            'isDummy' => config('filkomhub.sso_driver') === 'dummy',
            'ssoDown' => (bool) $request->session()->get(DummySsoProvider::SIMULATE_DOWN, false),
            'now' => $now,
            // Panel "Hari ini di FILKOM": data dari modul lewat kontrak. Bila modul belum terpasang
            // atau gagal, panel tetap tampil tanpa angka; halaman masuk tidak boleh ikut gagal.
            'rooms' => $this->fromProvider(RoomSnapshotProvider::class, fn (RoomSnapshotProvider $p) => $p->snapshot($now)),
            'nextEvent' => $this->fromProvider(UpcomingEventProvider::class, fn (UpcomingEventProvider $p) => $p->next($now)),
        ]);
    }

    /**
     * @template T
     *
     * @param  class-string<T>  $contract
     */
    private function fromProvider(string $contract, callable $read): mixed
    {
        if (! app()->bound($contract)) {
            return null;
        }

        return rescue(fn () => $read(app($contract)), null, report: false);
    }

    public function redirectToSso(): RedirectResponse
    {
        try {
            return redirect()->away($this->sso->redirectUrl());
        } catch (SsoUnavailable) {
            return redirect()->route('login')
                ->withErrors(['sso' => 'SSO UB tidak merespons. Coba lagi beberapa menit lagi; data Anda di FilkomHub tidak terpengaruh.']);
        }
    }

    /** Hanya mode dummy: nyalakan/matikan simulasi SSO tidak tersedia untuk menguji FAC-AC-11.4. */
    public function toggleSsoSimulation(Request $request): RedirectResponse
    {
        abort_unless(config('filkomhub.sso_driver') === 'dummy', 404);

        $request->session()->put(DummySsoProvider::SIMULATE_DOWN, ! $request->session()->get(DummySsoProvider::SIMULATE_DOWN, false));

        return redirect()->route('login');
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
