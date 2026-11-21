<?php

namespace App\Shared\Module;

use App\Shared\Navigation\NavigationRegistry;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

/**
 * Kerangka bersama untuk service provider setiap modul.
 *
 * Setiap modul berada di app/Modules/{Nama} dengan struktur yang sama:
 *   Contracts/        antarmuka publik, satu-satunya yang boleh dipakai modul lain
 *   Presentation/     controller, komponen Livewire, Form Request, middleware
 *   Application/      use case (satu kelas per use case), DTO, port
 *   Domain/           entitas dan aturan bisnis murni (tanpa Laravel)
 *   Infrastructure/   model Eloquent, repository, adapter eksternal, job
 *   Database/         migrasi dan seeder milik schema modul
 *   resources/views/  view Blade dengan namespace nama modul (huruf kecil)
 *   routes/web.php    rute modul, otomatis memakai middleware web + auth
 */
abstract class ModuleServiceProvider extends ServiceProvider
{
    /** Nama folder modul, misalnya "Facility". */
    abstract protected function module(): string;

    /** Prefix URL modul, misalnya "ruang". Kosong berarti tanpa prefix. */
    protected function prefix(): string
    {
        return '';
    }

    /** Daftarkan item menu modul ke navigasi berbasis peran. */
    protected function navigation(NavigationRegistry $nav): void {}

    public function boot(): void
    {
        $path = $this->modulePath();
        $key = strtolower($this->module());

        if (is_dir($path.'/Database/Migrations')) {
            $this->loadMigrationsFrom($path.'/Database/Migrations');
        }

        if (is_dir($path.'/resources/views')) {
            $this->loadViewsFrom($path.'/resources/views', $key);
        }

        if (is_file($path.'/routes/web.php') && ! $this->app->routesAreCached()) {
            Route::middleware(['web', 'auth'])
                ->prefix($this->prefix())
                ->name($key.'.')
                ->group($path.'/routes/web.php');
        }

        $this->navigation($this->app->make(NavigationRegistry::class));
    }

    protected function modulePath(): string
    {
        return app_path('Modules/'.$this->module());
    }
}
