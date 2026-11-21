<?php

namespace App\Modules\Facility\Providers;

use App\Modules\Auth\Contracts\RoleCode;
use App\Shared\Module\ModuleServiceProvider;
use App\Shared\Navigation\NavigationRegistry;
use App\Shared\Navigation\NavItem;

final class FacilityModuleServiceProvider extends ModuleServiceProvider
{
    protected function module(): string
    {
        return 'Facility';
    }

    protected function prefix(): string
    {
        return 'ruang';
    }

    protected function navigation(NavigationRegistry $nav): void
    {
        $nav->add(new NavItem('facility.ruang', 'Ruang', 'door-open', NavigationRegistry::GROUP_MAIN,
            [RoleCode::Mahasiswa->value, RoleCode::Dosen->value, RoleCode::PengurusLoLso->value], 30,
            ['facility.ruang', 'facility.booking', 'facility.kerusakan']));

        $admins = [RoleCode::AdminSarpras->value, RoleCode::AdminLab->value];
        $nav->add(new NavItem('facility.persetujuan', 'Persetujuan booking', 'clipboard-check', NavigationRegistry::GROUP_WORK, $admins, 150));
        $nav->add(new NavItem('facility.kelola', 'Kelola ruang', 'building-2', NavigationRegistry::GROUP_WORK, $admins, 160));
    }
}
