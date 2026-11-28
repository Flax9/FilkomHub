<?php

namespace App\Modules\Advisor;

use App\Core\Contracts\AcademicRecords;
use App\Core\Models\Role;
use App\Core\Services\NavigationRegistry;
use App\Modules\Advisor\Adapters\AkademikRecordsDummyAdapter;
use App\Modules\Advisor\Console\SyncAcademicDataCommand;
use App\Modules\Advisor\Livewire\Dashboard;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

/**
 * Modul Advisor (ADV): dasbor studi, rencana studi, eskalasi ke Dosen PA/Portal.
 * Pemilik schema `advisor`. Fitur AI belum termasuk fondasi ini.
 */
class AdvisorServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/config/advisor.php', 'advisor');

        // Ganti dengan adapter API akademik asli bila sudah tersedia (PLT-AS-02).
        $this->app->singleton(AcademicRecords::class, AkademikRecordsDummyAdapter::class);
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([SyncAcademicDataCommand::class]);
        }

        // Sinkron data akademik minimal harian (ADV-NF-10).
        $this->callAfterResolving(Schedule::class, function (Schedule $schedule) {
            $schedule->command('advisor:sync-akademik')->dailyAt('02:00')->withoutOverlapping();
        });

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
