<?php

namespace App\Modules\Portal\Console\Commands;

use App\Modules\Portal\Services\AnnouncementService;
use Illuminate\Console\Command;

/**
 * Menerbitkan pengumuman berstatus terjadwal yang telah mencapai waktu publish (POR-F-06).
 */
class PublishScheduledAnnouncementsCommand extends Command
{
    protected $signature = 'portal:publish-scheduled-announcements';

    protected $description = 'Terbitkan pengumuman terjadwal yang telah melewati waktu publikasi dan kirim notifikasinya.';

    public function handle(AnnouncementService $announcements): int
    {
        $published = $announcements->publishDueScheduled();
        $this->info("Pengumuman terjadwal diterbitkan: {$published}");

        return self::SUCCESS;
    }
}
