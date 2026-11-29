<?php

namespace App\Modules\Advisor\Console;

use App\Modules\Advisor\Services\AcademicSyncService;
use Illuminate\Console\Command;

/**
 * Sinkron data akademik semua mahasiswa (ADV-UC-03). Dijadwalkan harian di AdvisorServiceProvider.
 */
class SyncAcademicDataCommand extends Command
{
    protected $signature = 'advisor:sync-akademik';

    protected $description = 'Sinkron profil dan riwayat nilai mahasiswa dari sistem akademik ke schema advisor';

    public function handle(AcademicSyncService $sync): int
    {
        $summary = $sync->syncAll();

        $this->info(sprintf(
            'Tersinkron: %d, tidak ditemukan: %d, sistem akademik tidak tersedia: %d',
            $summary[AcademicSyncService::RESULT_SYNCED],
            $summary[AcademicSyncService::RESULT_NOT_FOUND],
            $summary[AcademicSyncService::RESULT_UNAVAILABLE],
        ));

        return self::SUCCESS;
    }
}
