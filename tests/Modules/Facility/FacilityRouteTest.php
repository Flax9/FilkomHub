<?php

namespace Tests\Modules\Facility;

use App\Core\Contracts\AcademicSystem;
use App\Core\Models\Role;
use App\Modules\Facility\FacilityAccess;
use App\Modules\Facility\Livewire\Dashboard;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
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
    public function test_dasbor_facility_terbuka_untuk_peran_yang_tepat(string $role): void
    {
        $this->actingAs($this->userWithRole($role))->get('/facility')->assertOk()->assertSee('Ruang');
    }

    public function test_admin_portal_tidak_boleh_membuka_facility(): void
    {
        $this->actingAs($this->userWithRole(Role::ADMIN_PORTAL))->get('/facility')->assertForbidden();
    }

    public function test_adapter_akademik_dummy_terpasang_di_balik_kontrak(): void
    {
        $monday = CarbonImmutable::parse('2026-11-30'); // Senin

        $schedules = app(AcademicSystem::class)->classSchedules($monday, 'F2.3');

        $this->assertNotEmpty($schedules);
        $this->assertSame('F2.3', $schedules[0]->roomCode);
    }

    public function test_tombol_uji_mengirim_notifikasi_ke_portal(): void
    {
        $user = $this->userWithRole(Role::MAHASISWA);

        Livewire::actingAs($user)->test(Dashboard::class)->call('sendTestNotification')->assertDispatched('toast');

        $this->assertDatabaseHas('portal.notifications', ['user_id' => $user->id, 'source_module' => 'facility']);
    }
}
