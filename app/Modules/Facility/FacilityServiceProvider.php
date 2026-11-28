<?php

namespace App\Modules\Facility;

use App\Core\Contracts\AcademicSystem;
use App\Core\Models\Role;
use App\Core\Services\NavigationRegistry;
use App\Modules\Facility\Adapters\AkademikDummyAdapter;
use App\Modules\Facility\Livewire\Dashboard;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

/**
 * Modul Facility (FAC): cari & booking ruang, persetujuan, laporan kerusakan.
 * Pemilik schema `facility`. Tanpa QR check-in dan tanpa AI (batasan SRS).
 */
class FacilityServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Ganti dengan adapter API akademik asli bila sudah tersedia.
        $this->app->singleton(AcademicSystem::class, AkademikDummyAdapter::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/Database/Migrations');
        $this->loadViewsFrom(__DIR__.'/resources/views', 'facility');

        Route::middleware(['web', 'auth'])
            ->prefix('facility')
            ->name('facility.')
            ->group(__DIR__.'/routes/web.php');

        Livewire::component('facility.dashboard', Dashboard::class);

        $this->app->make(NavigationRegistry::class)->add(
            group: 'Fasilitas',
            label: 'Ruang',
            route: 'facility.dashboard',
            icon: 'door-open',
            roles: [Role::MAHASISWA, Role::DOSEN, Role::ADMIN_FASILITAS],
            active: 'facility.*',
        );
    }
}
