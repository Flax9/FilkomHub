<?php

namespace App\Modules\Portal\Livewire;

use App\Modules\Portal\Models\Announcement;
use App\Modules\Portal\Models\PortalEvent;
use App\Modules\Portal\Services\AnnouncementService;
use App\Modules\Portal\Services\NotificationService;
use App\Modules\Portal\Services\TicketService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Beranda Portal (SCR-02): pengumuman tertarget, pencarian, notifikasi terbaru, dan agenda.
 */
#[Layout('layouts.app')]
#[Title('Beranda')]
class Dashboard extends Component
{
    public string $q = '';

    public string $category = '';

    public string $dateFrom = '';

    public string $dateTo = '';

    public bool $showFilters = false;

    public function resetFilters(): void
    {
        $this->reset(['q', 'category', 'dateFrom', 'dateTo']);
    }

    public function toggleFilters(): void
    {
        $this->showFilters = ! $this->showFilters;
    }

    public function render(
        AnnouncementService $announcements,
        NotificationService $notifications,
        TicketService $tickets,
    ): View {
        $user = auth()->user();
        $profile = $announcements->userProfile($user);

        $visible = $announcements->visibleFor($user, [
            'q' => $this->q,
            'category' => $this->category,
            'date_from' => $this->dateFrom,
            'date_to' => $this->dateTo,
        ]);

        $unreadMandatoryCount = $visible
            ->filter(fn (Announcement $a) => $a->is_mandatory && ! $a->getAttribute('is_read_by_user'))
            ->count();

        $upcomingEvents = PortalEvent::query()
            ->where('status', PortalEvent::STATUS_AKTIF)
            ->where('ends_at', '>=', now())
            ->orderBy('starts_at')
            ->limit(3)
            ->get();

        return view('portal::livewire.dashboard', [
            'firstName' => Str::before($user->name, ' '),
            'profile' => $profile,
            'announcements' => $visible,
            'categories' => Announcement::CATEGORIES,
            'unreadMandatoryCount' => $unreadMandatoryCount,
            'notifications' => $notifications->latestFor($user->id, 5),
            'unreadNotifications' => $notifications->unreadCount($user->id),
            'ticketCount' => $tickets->countFor($user->id),
            'upcomingEvents' => $upcomingEvents,
            'canManageAnnouncements' => $announcements->canManage($user),
            'hasActiveFilter' => $this->q !== '' || $this->category !== '' || $this->dateFrom !== '' || $this->dateTo !== '',
        ]);
    }
}
