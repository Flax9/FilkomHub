<?php

namespace Tests\Modules\Portal;

use App\Core\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PortalRouteTest extends TestCase
{
    use RefreshDatabase;

    public static function allRoles(): array
    {
        return array_combine(Role::ALL, array_map(fn ($r) => [$r], Role::ALL));
    }

    #[DataProvider('allRoles')]
    public function test_beranda_portal_terbuka_untuk_semua_peran(string $role): void
    {
        $this->actingAs($this->userWithRole($role))
            ->get('/portal')
            ->assertOk()
            ->assertSee('Beranda');
    }
}
