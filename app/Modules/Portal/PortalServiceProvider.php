<?php

namespace App\Modules\Portal;

use App\Core\Contracts\Events\EscalationTicketRequested;
use App\Core\Contracts\Events\NotificationRequested;
use App\Core\Contracts\NotificationInbox;
use App\Core\Models\Role;
use App\Core\Services\NavigationRegistry;
use App\Modules\Portal\Listeners\CreateEscalationTicket;
use App\Modules\Portal\Listeners\StoreRequestedNotification;
use App\Modules\Portal\Livewire\Dashboard;
use App\Modules\Portal\Services\NotificationService;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

/**
 * Modul Portal (POR): pengumuman, pusat notifikasi, helpdesk tiket.
 * Pemilik schema `portal` dan pendengar event notifikasi/eskalasi dari modul lain.
 */
class PortalServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(NotificationInbox::class, NotificationService::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/Database/Migrations');
        $this->loadViewsFrom(__DIR__.'/resources/views', 'portal');

        Route::middleware(['web', 'auth'])
            ->prefix('portal')
            ->name('portal.')
            ->group(__DIR__.'/routes/web.php');

        Livewire::component('portal.dashboard', Dashboard::class);

        Event::listen(NotificationRequested::class, StoreRequestedNotification::class);
        Event::listen(EscalationTicketRequested::class, CreateEscalationTicket::class);

        $this->app->make(NavigationRegistry::class)->add(
            group: 'Portal',
            label: 'Beranda',
            route: 'portal.dashboard',
            icon: 'house',
            roles: Role::ALL,
            active: 'portal.*',
        );
    }
}
