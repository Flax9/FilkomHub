<?php

namespace Tests\Core;

use App\Core\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SsoLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_tamu_diarahkan_ke_halaman_masuk(): void
    {
        $this->get('/portal')->assertRedirect(route('login'));
        $this->get('/login')->assertOk()->assertSee('Masuk dengan SSO UB');
    }

    public function test_tombol_sso_mengarah_ke_pemilih_akun_dummy(): void
    {
        $this->get(route('sso.redirect'))->assertRedirect(route('sso.dummy'));
    }

    public function test_sso_tidak_tersedia_menampilkan_pesan_jelas(): void // FAC-AC-11.4
    {
        $this->post(route('sso.simulate-down'))->assertRedirect(route('login'));

        $this->get('/login')->assertSee('Layanan SSO UB sedang tidak tersedia')->assertSee('Pulihkan SSO');
        $this->get(route('sso.redirect'))->assertRedirect(route('login'))->assertSessionHasErrors('sso');

        $this->post(route('sso.simulate-down')); // pulihkan
        $this->get(route('sso.redirect'))->assertRedirect(route('sso.dummy'));
    }

    public function test_pemilih_akun_dummy_menampilkan_akun_seed(): void
    {
        $user = $this->userWithRole(Role::DOSEN);

        $this->get(route('sso.dummy'))->assertOk()->assertSee($user->name)->assertSee($user->nim_nip);
    }

    public function test_memilih_akun_masuk_dan_diarahkan_sesuai_peran(): void
    {
        $admin = $this->userWithRole(Role::ADMIN_FASILITAS);

        $this->post(route('sso.callback'), ['user_id' => $admin->id])
            ->assertRedirect(route('facility.dashboard'));

        $this->assertAuthenticatedAs($admin);
    }

    public function test_akun_tidak_dikenal_ditolak(): void
    {
        $this->post(route('sso.callback'), ['user_id' => 999999])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('sso');

        $this->assertGuest();
    }

    public function test_keluar_mengakhiri_sesi(): void
    {
        $this->actingAs($this->userWithRole(Role::MAHASISWA))
            ->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }
}
