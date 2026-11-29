<?php

namespace App\Modules\Portal\Livewire;

use App\Modules\Portal\Models\Announcement;
use App\Modules\Portal\Services\AnnouncementService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Detail pengumuman (SCR-03): menandai sudah dibaca, unduh lampiran, dan statistik baca penerbit.
 */
#[Layout('layouts.app')]
#[Title('Pengumuman')]
class AnnouncementDetail extends Component
{
    public Announcement $announcement;

    public function mount(Announcement $announcement, AnnouncementService $announcements): void
    {
        $user = auth()->user();
        abort_unless($announcements->canView($user, $announcement), 403);

        $this->announcement = $announcement->load(['publisher', 'audiences']);
        $announcements->markRead($this->announcement, $user);
    }

    public function render(AnnouncementService $announcements): View
    {
        $user = auth()->user();
        $canSeeStats = $announcements->canApproveLolso($user)
            || $announcements->publisherFor($user)?->id === $this->announcement->publisher_id;

        return view('portal::livewire.announcement-detail', [
            'stats' => $canSeeStats ? $announcements->readStatistics($this->announcement) : null,
            'canSeeStats' => $canSeeStats,
        ]);
    }
}
