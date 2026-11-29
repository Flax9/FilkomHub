<?php

namespace Tests\Modules\Advisor;

use App\Core\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Halaman awal staf Advisor setelah masuk (A-3): langsung ke halaman kerjanya, bukan beranda Portal. */
class StaffHomeTest extends TestCase
{
    use RefreshDatabase;

    public static function staff(): array
    {
        return [
            'staf_ult' => [Role::STAF_ULT, 'advisor.portfolio.verification', '/advisor/verifikasi-portofolio'],
            'staf_akademik' => [Role::STAF_AKADEMIK, 'advisor.regulation', '/advisor/regulasi'],
        ];
    }

    #[DataProvider('staff')]
    public function test_staf_diarahkan_ke_halaman_kerjanya_setelah_masuk(string $role, string $routeName, string $path): void
    {
        $user = $this->userWithRole($role);

        $this->assertSame($routeName, $user->homeRoute());
        $this->assertSame(url($path), route($routeName));

        $this->post(route('sso.callback'), ['user_id' => $user->id])->assertRedirect(route($routeName));
        $this->get($path)->assertOk();
        $this->get('/')->assertRedirect(route($routeName));
    }

    public function test_peran_lain_tetap_ke_halaman_awal_semula(): void
    {
        $this->assertSame('portal.dashboard', $this->userWithRole(Role::MAHASISWA)->homeRoute());
        $this->assertSame('portal.dashboard', $this->userWithRole(Role::DOSEN)->homeRoute());
        $this->assertSame('portal.dashboard', $this->userWithRole(Role::PENGURUS_ORGANISASI)->homeRoute());
        $this->assertSame('facility.dashboard', $this->userWithRole(Role::PETUGAS_KEAMANAN)->homeRoute());
    }
}
