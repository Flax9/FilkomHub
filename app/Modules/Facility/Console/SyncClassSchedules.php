<?php

namespace App\Modules\Facility\Console;

use App\Modules\Facility\Services\ClassScheduleSync;
use Illuminate\Console\Command;

class SyncClassSchedules extends Command
{
    protected $signature = 'facility:sync-class-schedules';

    protected $description = 'Sinkronkan jadwal kuliah dari Sistem Akademik ke facility.class_schedules (FAC-F-05)';

    public function handle(ClassScheduleSync $sync): int
    {
        $count = $sync->sync();
        $this->info("{$count} slot jadwal kuliah tersinkron.");

        return self::SUCCESS;
    }
}
