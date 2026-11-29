<?php

namespace Tests\Modules\Facility;

use App\Core\Contracts\AcademicSystem;
use App\Core\Models\Role;
use App\Modules\Facility\Database\Seeders\FacilitySeeder;
use App\Modules\Facility\FacilityAccess;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class FacilityRouteTest extends TestCase
{
    use RefreshDatabase;

    public static function allowedRoles(): array
    {
        return array_combine(FacilityAccess::ALL, array_map(fn ($r) => [$r], FacilityAccess::ALL));
    }

    #[DataProvider('allowedRoles')]
    public function test_halaman_ruang_terbuka_untuk_peran_facility(string $role): void
    {
        $user = $this->userWithRole($role);

        $home = match ($role) {
            Role::ADMIN_FASILITAS => '/facility/persetujuan',
            Role::PETUGAS_KEAMANAN => '/facility/verifikasi',
            Role::PETUGAS_PEMELIHARAAN => '/facility/pemeliharaan',
            Role::PIMPINAN => '/facility/laporan',
            default => '/facility/ruang',
        };
        $this->actingAs($user)->get('/facility')->assertRedirect($home);
        $this->actingAs($user)->get('/facility/ruang')->assertOk()->assertSee('Cari ruang');
    }

    public function test_tamu_dialihkan_ke_masuk_sso_dan_kata_sandi_tidak_disimpan(): void // AC-11.1
    {
        $this->get('/facility')->assertRedirect(route('login'));
        $this->get('/facility/booking/baru?ruang=F2.3')->assertRedirect(route('login'));
        $this->assertFalse(Schema::hasColumn('core.users', 'password'), 'Identitas dari SSO; tidak ada kolom kata sandi');
    }

    public function test_staf_ult_dan_staf_akademik_bisa_booking_dan_lapor_tetapi_bukan_admin(): void // KD-12
    {
        $this->seed(FacilitySeeder::class);

        foreach ([Role::STAF_ULT, Role::STAF_AKADEMIK] as $role) {
            $user = $this->userWithRole($role);
            $this->actingAs($user)->get('/facility/booking/baru?ruang=F2.3')->assertOk();
            $this->actingAs($user)->get('/facility/kerusakan?ruang=F2.3')->assertOk();
            $this->actingAs($user)->get('/facility/persetujuan')->assertForbidden();
            $this->actingAs($user)->get('/facility/laporan')->assertForbidden();
            $this->actingAs($user)->get('/facility/verifikasi')->assertForbidden();
        }
    }

    public function test_admin_portal_tidak_boleh_membuka_facility(): void
    {
        $this->actingAs($this->userWithRole(Role::ADMIN_PORTAL))->get('/facility/ruang')->assertForbidden();
    }

    public function test_adapter_akademik_dummy_terpasang_di_balik_kontrak(): void
    {
        $monday = CarbonImmutable::parse('2026-11-30');

        $schedules = app(AcademicSystem::class)->classSchedules($monday, 'F2.3');

        $this->assertNotEmpty($schedules);
        $this->assertSame('F2.3', $schedules[0]->roomCode);
    }
}
