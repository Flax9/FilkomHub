<?php

use App\Modules\Auth\Infrastructure\Sso\DummySsoProvider;
use Illuminate\Support\Facades\DB;

beforeEach(fn () => seedAuth());

it('mengarahkan tamu ke halaman masuk', function () {
    $this->get('/')->assertRedirect(route('login'));
    $this->get('/beranda')->assertRedirect(route('login'));
});

it('menampilkan halaman masuk dengan tombol SSO UB', function () {
    $this->get(route('login'))->assertOk()->assertSee('Masuk dengan SSO UB');
});

it('menampilkan pilihan akun demo di SSO dummy', function () {
    $this->get(route('auth.sso.dummy'))
        ->assertOk()
        ->assertSee('Mahasiswa')
        ->assertSee('Admin Sarana Prasarana');
});

it('login lewat callback SSO bertanda tangan dan mencatat audit', function () {
    $this->get(DummySsoProvider::callbackUrlFor(RANI))->assertRedirect(route('home'));

    $user = demoUser(RANI);
    $this->assertAuthenticatedAs($user);
    expect(DB::connection('auth')->table('audit_logs')->where('aksi', 'login')->where('actor_id', $user->id)->exists())->toBeTrue()
        ->and(DB::connection('auth')->table('sessions')->where('user_id', $user->id)->exists())->toBeTrue();
});

it('menolak callback yang tanda tangannya dipalsukan', function () {
    $tampered = str_replace(RANI, YOGA, DummySsoProvider::callbackUrlFor(RANI));

    $this->get($tampered)->assertRedirect(route('login'))->assertSessionHas('sso_error');
    $this->assertGuest();
});

it('menolak akun yang tidak aktif', function () {
    DB::connection('auth')->table('users')->where('nim_nip', RANI)->update(['status_aktif' => false]);

    $this->get(DummySsoProvider::callbackUrlFor(RANI))->assertRedirect(route('login'))->assertSessionHas('sso_error');
    $this->assertGuest();
});

it('mengarahkan ke halaman awal sesuai peran', function (string $nim, string $route) {
    loginAs($nim);
    $this->get('/')->assertRedirect(route($route));
    $this->get(route($route))->assertOk();
})->with([
    'mahasiswa' => [RANI, 'portal.beranda'],
    'dosen PA' => [BUDI, 'advisor.bimbingan'],
    'admin sarpras' => [SARI, 'facility.persetujuan'],
    'petugas unit' => [DIMAS, 'portal.antrean'],
    'penerbit' => [HUMAS, 'portal.penerbit'],
    'admin portal' => [YOGA, 'portal.triase'],
    'staf akademik' => [LESTARI, 'advisor.regulasi'],
]);

it('keluar dan mengakhiri sesi', function () {
    loginAs(RANI);
    $this->post(route('logout'))->assertRedirect(route('login'));
    $this->assertGuest();
});
