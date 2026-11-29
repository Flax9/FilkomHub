<?php

namespace App\Modules\Facility\Console;

use App\Modules\Facility\Services\BookingReminderService;
use Illuminate\Console\Command;

class SendBookingReminders extends Command
{
    protected $signature = 'facility:send-reminders';

    protected $description = 'Kirim pengingat ke Portal 1 jam sebelum booking yang disetujui dimulai (FAC-F-19)';

    public function handle(BookingReminderService $reminders): int
    {
        $count = $reminders->sendDue();
        $this->info("{$count} pengingat dikirim.");

        return self::SUCCESS;
    }
}
