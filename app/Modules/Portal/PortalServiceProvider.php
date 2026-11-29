<?php

namespace App\Modules\Portal;

use App\Core\Contracts\Events\EscalationTicketRequested;
use App\Core\Contracts\Events\NotificationRequested;
use App\Core\Contracts\NotificationInbox;
use App\Core\Models\Role;
use App\Core\Services\NavigationRegistry;
use App\Modules\Portal\Console\Commands\CheckTicketSlaCommand;
use App\Modules\Portal\Console\Commands\PruneExpiredTicketsCommand;
use App\Modules\Portal\Console\Commands\PublishScheduledAnnouncementsCommand;
use App\Modules\Portal\Console\Commands\SendEventRemindersCommand;
use App\Modules\Portal\Listeners\CreateEscalationTicket;
use App\Modules\Portal\Listeners\StoreRequestedNotification;
use App\Modules\Portal\Livewire\AnnouncementDetail;
use App\Modules\Portal\Livewire\AnnouncementManager;
use App\Modules\Portal\Livewire\Calendar;
use App\Modules\Portal\Livewire\Dashboard;
use App\Modules\Portal\Livewire\FaqDetail;
use App\Modules\Portal\Livewire\HelpCenter;
use App\Modules\Portal\Livewire\KnowledgeBaseIndex;
use App\Modules\Portal\Livewire\NotificationCenter;
use App\Modules\Portal\Livewire\NotificationPreferences;
use App\Modules\Portal\Livewire\RoutingAndFaqAdmin;
use App\Modules\Portal\Livewire\ServiceReport;
use App\Modules\Portal\Livewire\TicketCreate;
use App\Modules\Portal\Livewire\TicketDetail;
use App\Modules\Portal\Livewire\TicketList;
use App\Modules\Portal\Livewire\TicketQueue;
use App\Modules\Portal\Livewire\TicketTriage;
use App\Modules\Portal\Services\NotificationService;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

/**
 * Modul Portal (POR): pengumuman, kalender kegiatan, pusat notifikasi, helpdesk tiket.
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
        Livewire::component('portal.announcement-detail', AnnouncementDetail::class);
        Livewire::component('portal.announcement-manager', AnnouncementManager::class);
        Livewire::component('portal.calendar', Calendar::class);
        Livewire::component('portal.notification-center', NotificationCenter::class);
        Livewire::component('portal.notification-preferences', NotificationPreferences::class);
        Livewire::component('portal.help-center', HelpCenter::class);
        Livewire::component('portal.knowledge-base-index', KnowledgeBaseIndex::class);
        Livewire::component('portal.faq-detail', FaqDetail::class);
        Livewire::component('portal.ticket-create', TicketCreate::class);
        Livewire::component('portal.ticket-list', TicketList::class);
        Livewire::component('portal.ticket-detail', TicketDetail::class);
        Livewire::component('portal.ticket-queue', TicketQueue::class);
        Livewire::component('portal.ticket-triage', TicketTriage::class);
        Livewire::component('portal.routing-and-faq-admin', RoutingAndFaqAdmin::class);
        Livewire::component('portal.service-report', ServiceReport::class);

        Event::listen(NotificationRequested::class, StoreRequestedNotification::class);
        Event::listen(EscalationTicketRequested::class, CreateEscalationTicket::class);

        if ($this->app->runningInConsole()) {
            $this->commands([
                SendEventRemindersCommand::class,
                CheckTicketSlaCommand::class,
                PruneExpiredTicketsCommand::class,
                PublishScheduledAnnouncementsCommand::class,
            ]);
        }

        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            $schedule->command('portal:send-event-reminders')->hourly();
            $schedule->command('portal:check-ticket-sla')->hourly();
            $schedule->command('portal:prune-expired-tickets')->daily();
            $schedule->command('portal:publish-scheduled-announcements')->everyFiveMinutes();
        });

        $navigation = $this->app->make(NavigationRegistry::class);

        $navigation->add(
            group: 'Portal',
            label: 'Beranda',
            route: 'portal.dashboard',
            icon: 'house',
            roles: Role::ALL,
            active: 'portal.dashboard',
        );

        $navigation->add(
            group: 'Portal',
            label: 'Kalender',
            route: 'portal.calendar',
            icon: 'calendar-days',
            roles: Role::ALL,
            active: 'portal.calendar',
        );

        $navigation->add(
            group: 'Portal',
            label: 'Bantuan',
            route: 'portal.help',
            icon: 'info',
            roles: Role::ALL,
            active: 'portal.help*',
        );

        $navigation->add(
            group: 'Portal',
            label: 'Tiket saya',
            route: 'portal.tickets.index',
            icon: 'inbox',
            roles: Role::ALL,
            active: 'portal.tickets.*',
        );

        $navigation->add(
            group: 'Portal',
            label: 'Notifikasi',
            route: 'portal.notifications',
            icon: 'bell',
            roles: Role::ALL,
            active: 'portal.notifications',
        );

        $navigation->add(
            group: 'Kelola Portal',
            label: 'Kelola pengumuman',
            route: 'portal.manage.announcements',
            icon: 'inbox',
            roles: [Role::ADMIN_PORTAL, Role::DOSEN],
            active: 'portal.manage.announcements',
        );

        $navigation->add(
            group: 'Kelola Portal',
            label: 'Antrean tiket',
            route: 'portal.manage.queue',
            icon: 'users',
            roles: [Role::ADMIN_PORTAL, Role::DOSEN],
            active: 'portal.manage.queue',
        );

        $navigation->add(
            group: 'Kelola Portal',
            label: 'Triase tiket',
            route: 'portal.manage.triage',
            icon: 'circle-alert',
            roles: [Role::ADMIN_PORTAL],
            active: 'portal.manage.triage',
        );

        $navigation->add(
            group: 'Kelola Portal',
            label: 'Routing & SLA',
            route: 'portal.manage.routing',
            icon: 'info',
            roles: [Role::ADMIN_PORTAL],
            active: 'portal.manage.routing',
        );

        $navigation->add(
            group: 'Kelola Portal',
            label: 'Laporan layanan',
            route: 'portal.manage.reports',
            icon: 'circle-check',
            roles: [Role::ADMIN_PORTAL, Role::PIMPINAN, Role::DOSEN],
            active: 'portal.manage.reports',
        );
    }
}
