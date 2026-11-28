<?php

namespace App\Modules\Advisor;

use App\Core\Models\Role;
use App\Core\Services\NavigationRegistry;
use App\Modules\Advisor\Livewire\Dashboard;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

/**
 * Modul Advisor (ADV): dasbor studi, rencana studi, eskalasi ke Dosen PA/Portal.
 * Pemilik schema `advisor`. Fitur AI belum termasuk fondasi ini.
 */
class AdvisorServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/Database/Migrations');
        $this->loadViewsFrom(__DIR__.'/resources/views', 'advisor');

        Route::middleware(['web', 'auth'])
            ->prefix('advisor')
            ->name('advisor.')
            ->group(__DIR__.'/routes/web.php');

        Livewire::component('advisor.dashboard', Dashboard::class);

        $this->app->make(NavigationRegistry::class)->add(
            group: 'Akademik',
            label: 'Dasbor studi',
            route: 'advisor.dashboard',
            icon: 'graduation-cap',
            roles: [Role::MAHASISWA, Role::DOSEN],
            active: 'advisor.*',
        );
    }
}
