<?php

namespace App\Modules\Portal\Providers;

use App\Modules\Auth\Contracts\RoleCode;
use App\Modules\Portal\Application\Ports\NotificationInbox;
use App\Modules\Portal\Application\ReceiveNotification;
use App\Modules\Portal\Contracts\NotificationIntakeContract;
use App\Modules\Portal\Infrastructure\Persistence\EloquentNotificationInbox;
use App\Modules\Portal\Infrastructure\Persistence\Models\Notification;
use App\Shared\Module\ModuleServiceProvider;
use App\Shared\Navigation\NavigationRegistry;
use App\Shared\Navigation\NavItem;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;

final class PortalModuleServiceProvider extends ModuleServiceProvider
{
    protected function module(): string
    {
        return 'Portal';
    }

    public function register(): void
    {
        $this->app->bind(NotificationInbox::class, EloquentNotificationInbox::class);
        $this->app->bind(NotificationIntakeContract::class, ReceiveNotification::class);
    }

    public function boot(): void
    {
        parent::boot();

        // Jumlah notifikasi belum dibaca untuk lonceng di header shell.
        View::composer('components.layouts.app', function ($view) {
            $view->with('unreadCount', Auth::check()
                ? Notification::query()->for((int) Auth::id())->unread()->count()
                : 0);
        });
    }

    protected function navigation(NavigationRegistry $nav): void
    {
        $main = NavigationRegistry::GROUP_MAIN;
        $work = NavigationRegistry::GROUP_WORK;

        $nav->add(new NavItem('portal.beranda', 'Beranda', 'house', $main, order: 10));
        $nav->add(new NavItem('portal.kalender', 'Kalender', 'calendar-days', $main, order: 20));
        $nav->add(new NavItem('portal.bantuan', 'Bantuan', 'life-buoy', $main, order: 50));

        $nav->add(new NavItem('portal.penerbit', 'Buat pengumuman', 'megaphone', $work, [RoleCode::Penerbit->value], 110));
        $nav->add(new NavItem('portal.antrean', 'Antrean tiket', 'inbox', $work, [RoleCode::PetugasUnit->value], 120));
        $nav->add(new NavItem('portal.triase', 'Triase tiket', 'split', $work, [RoleCode::AdminPortal->value], 130));
        $nav->add(new NavItem('portal.routing', 'Routing & SLA', 'route', $work, [RoleCode::AdminPortal->value], 140));
    }
}
