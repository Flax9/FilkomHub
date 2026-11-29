<?php

namespace App\Modules\Portal\Livewire;

use App\Modules\Portal\Services\NotificationService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Pusat notifikasi terpadu (SCR-04): semua notifikasi dari Portal, Facility, dan Advisor.
 */
#[Layout('layouts.app')]
#[Title('Notifikasi')]
class NotificationCenter extends Component
{
    use WithPagination;

    #[Url]
    public string $tab = 'semua';

    public function setTab(string $tab): void
    {
        if (in_array($tab, ['semua', 'belum', 'penting'], true)) {
            $this->tab = $tab;
            $this->resetPage();
        }
    }

    public function markAllRead(NotificationService $notifications): void
    {
        $notifications->markAllAsRead((int) auth()->id());
        $this->dispatch('toast', message: 'Semua notifikasi ditandai dibaca.');
    }

    public function openNotification(int $notificationId, NotificationService $notifications): mixed
    {
        $notification = $notifications->markAsRead($notificationId, (int) auth()->id());

        if ($notification !== null && $notification->url) {
            return $this->redirect($notification->url);
        }

        return null;
    }

    public function render(NotificationService $notifications): View
    {
        $userId = (int) auth()->id();

        return view('portal::livewire.notification-center', [
            'notifications' => $notifications->listFor($userId, $this->tab),
            'counts' => $notifications->countsFor($userId),
        ]);
    }
}
