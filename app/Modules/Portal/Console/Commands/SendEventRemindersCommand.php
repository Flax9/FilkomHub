<?php

namespace App\Modules\Portal\Console\Commands;

use App\Modules\Portal\Services\CalendarService;
use Illuminate\Console\Command;

/**
 * Mengirim pengingat kegiatan H-1 untuk pengguna yang menandai kegiatan (POR-F-12).
 */
class SendEventRemindersCommand extends Command
{
    protected $signature = 'portal:send-event-reminders';

    protected $description = 'Kirim notifikasi pengingat H-1 untuk kegiatan kalender yang ditandai pengguna.';

    public function handle(CalendarService $calendar): int
    {
        $count = $calendar->sendDueReminders();
        $this->info("Pengingat kegiatan terkirim: {$count}");

        return self::SUCCESS;
    }
}
