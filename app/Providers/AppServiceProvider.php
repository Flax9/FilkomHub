<?php

namespace App\Providers;

use App\Core\Contracts\SsoProvider;
use App\Core\Services\DummySsoProvider;
use App\Core\Services\NavigationRegistry;
use Illuminate\Support\ServiceProvider;
use InvalidArgumentException;

/**
 * Wiring lapisan Core. Binding contract milik modul (AcademicSystem, NotificationInbox)
 * didaftarkan oleh ServiceProvider modul pemiliknya.
 */
class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(NavigationRegistry::class);

        $this->app->bind(SsoProvider::class, function () {
            return match (config('filkomhub.sso_driver')) {
                'dummy' => new DummySsoProvider,
                default => throw new InvalidArgumentException('SSO_DRIVER tidak dikenal: '.config('filkomhub.sso_driver')),
            };
        });
    }

    public function boot(): void
    {
        //
    }
}
