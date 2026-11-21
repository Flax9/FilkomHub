<?php

namespace App\Modules\Advisor\Providers;

use App\Modules\Advisor\Application\Ports\AIAdapter;
use App\Modules\Advisor\Infrastructure\AI\RuleOnlyAIAdapter;
use App\Modules\Auth\Contracts\RoleCode;
use App\Shared\Module\ModuleServiceProvider;
use App\Shared\Navigation\NavigationRegistry;
use App\Shared\Navigation\NavItem;

final class AdvisorModuleServiceProvider extends ModuleServiceProvider
{
    protected function module(): string
    {
        return 'Advisor';
    }

    protected function prefix(): string
    {
        return 'akademik';
    }

    public function register(): void
    {
        // ADV-NF-07. Adapter AI asli (container ai-service, scikit-learn) dipasang di sini
        // bila FILKOMHUB_AI_ENABLED=true; sampai tersedia, selalu berbasis aturan.
        $this->app->bind(AIAdapter::class, RuleOnlyAIAdapter::class);
    }

    protected function navigation(NavigationRegistry $nav): void
    {
        $nav->add(new NavItem('advisor.akademik', 'Akademik', 'graduation-cap', NavigationRegistry::GROUP_MAIN,
            [RoleCode::Mahasiswa->value], 40, ['advisor.akademik', 'advisor.rencana']));
        $nav->add(new NavItem('advisor.bimbingan', 'Mahasiswa bimbingan', 'users', NavigationRegistry::GROUP_WORK,
            [RoleCode::DosenPa->value], 170));
        $nav->add(new NavItem('advisor.regulasi', 'Parameter regulasi', 'scale', NavigationRegistry::GROUP_WORK,
            [RoleCode::StafAkademik->value], 180));
    }
}
