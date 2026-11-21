<?php

namespace App\Modules\Auth\Providers;

use App\Modules\Auth\Application\Ports\SsoProvider;
use App\Modules\Auth\Application\Ports\UserAccounts;
use App\Modules\Auth\Contracts\IdentityContract;
use App\Modules\Auth\Infrastructure\Persistence\EloquentIdentityRepository;
use App\Modules\Auth\Infrastructure\Persistence\EloquentUserAccounts;
use App\Modules\Auth\Infrastructure\Sso\DummySsoProvider;
use App\Modules\Auth\Presentation\Http\Middleware\EnsureRole;
use App\Shared\Module\ModuleServiceProvider;
use App\Shared\Navigation\NavigationRegistry;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;

final class AuthModuleServiceProvider extends ModuleServiceProvider
{
    protected function module(): string
    {
        return 'Auth';
    }

    public function register(): void
    {
        // scoped: cache identitas direset per request dan per job antrean.
        $this->app->scoped(IdentityContract::class, EloquentIdentityRepository::class);
        $this->app->bind(UserAccounts::class, EloquentUserAccounts::class);
        $this->app->bind(SsoProvider::class, fn () => match (config('filkomhub.integrations.sso_provider')) {
            'dummy' => new DummySsoProvider,
            default => throw new \InvalidArgumentException('Provider SSO belum tersedia: '.config('filkomhub.integrations.sso_provider')),
        });
    }

    public function boot(): void
    {
        parent::boot();

        $this->app->make(Router::class)->aliasMiddleware('role', EnsureRole::class);

        if (! $this->app->routesAreCached()) {
            Route::middleware('web')->group($this->modulePath().'/routes/guest.php');
        }

        // Shell aplikasi: identitas dan menu sesuai peran untuk <x-layouts.app>.
        View::composer('components.layouts.app', function ($view) {
            $me = $this->app->make(IdentityContract::class)->current();
            $nav = $this->app->make(NavigationRegistry::class);
            $view->with([
                'me' => $me,
                'navGroups' => $me ? $nav->groupsFor($me->roles) : [],
                'bottomNav' => $me ? $nav->bottomFor($me->roles) : [],
            ]);
        });
    }
}
