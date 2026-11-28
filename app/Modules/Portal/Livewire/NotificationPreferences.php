<?php

namespace App\Modules\Portal\Livewire;

use App\Modules\Portal\Services\NotificationPreferenceService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Preferensi kanal notifikasi (SCR-25).
 * Notifikasi Penting dan Pengumuman Wajib selalu aktif dan tidak dapat dimatikan.
 */
#[Layout('layouts.app')]
#[Title('Preferensi notifikasi')]
class NotificationPreferences extends Component
{
    public function toggleEmail(
        string $category,
        bool $enabled,
        NotificationPreferenceService $preferences,
    ): void {
        $preferences->setEmailEnabled((int) auth()->id(), $category, $enabled);

        $stateText = $enabled ? 'dinyalakan' : 'dimatikan';
        $this->dispatch('toast', message: "Email untuk \"{$category}\" {$stateText}.");
    }

    public function render(NotificationPreferenceService $preferences): View
    {
        return view('portal::livewire.notification-preferences', [
            'rows' => $preferences->forUser((int) auth()->id()),
        ]);
    }
}
