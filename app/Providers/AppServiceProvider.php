<?php

namespace App\Providers;

use App\Shared\Akademik\AkademikAdapter;
use App\Shared\Akademik\DummyAkademikAdapter;
use App\Shared\Navigation\NavigationRegistry;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(NavigationRegistry::class);

        $this->app->bind(AkademikAdapter::class, fn () => match (config('filkomhub.integrations.akademik_adapter')) {
            'dummy' => new DummyAkademikAdapter,
            default => throw new \InvalidArgumentException('Adapter akademik belum tersedia.'),
        });
    }

    public function boot(): void
    {
        Carbon::setLocale(config('app.locale'));

        // Cegah lazy loading (N+1) dan atribut tak dikenal saat development (PLT-NF-01).
        Model::shouldBeStrict(! $this->app->environment('production'));
    }
}
