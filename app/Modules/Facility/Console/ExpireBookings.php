<?php

namespace App\Modules\Facility\Console;

use App\Modules\Facility\Services\BookingApprovalService;
use Illuminate\Console\Command;

class ExpireBookings extends Command
{
    protected $signature = 'facility:expire-bookings';

    protected $description = 'Ubah pengajuan yang tidak diputuskan sampai waktu mulai menjadi Kedaluwarsa (FAC-AC-04.4)';

    public function handle(BookingApprovalService $approvals): int
    {
        $count = $approvals->expireOverdue();
        $this->info("{$count} pengajuan kedaluwarsa.");

        return self::SUCCESS;
    }
}
