<?php

namespace App\Modules\Portal\Listeners;

use App\Core\Contracts\Events\NotificationRequested;
use App\Modules\Portal\Services\NotificationService;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Menyimpan notifikasi dari FAC/ADV ke portal.notifications.
 * Berjalan di antrean Redis (worker `queue`); di pengujian QUEUE_CONNECTION=sync.
 */
class StoreRequestedNotification implements ShouldQueue
{
    public bool $afterCommit = true;

    public function __construct(private readonly NotificationService $notifications) {}

    public function handle(NotificationRequested $event): void
    {
        $this->notifications->store($event);
    }
}
