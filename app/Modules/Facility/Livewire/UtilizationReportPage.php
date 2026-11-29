<?php

namespace App\Modules\Facility\Livewire;

use App\Core\Models\Role;
use App\Modules\Facility\Services\UtilizationReportService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Laporan utilisasi ruang (FAC-F-15; FAC-AC-10.1 s.d. 10.4). Admin melihat unitnya; pimpinan memilih unit.
 */
#[Layout('layouts.app')]
#[Title('Laporan utilisasi')]
class UtilizationReportPage extends Component
{
    #[Url(as: 'dari')]
    public string $from = '';

    #[Url(as: 'sampai')]
    public string $to = '';

    #[Url]
    public string $unit = '';

    public function mount(): void
    {
        $month = CarbonImmutable::today()->startOfMonth();
        $this->from = $this->from ?: $month->toDateString();
        $this->to = $this->to ?: $month->endOfMonth()->toDateString();
    }

    public function render(): View
    {
        $viewer = auth()->user();
        $error = null;
        $report = null;

        try {
            $from = CarbonImmutable::parse($this->from);
            $to = CarbonImmutable::parse($this->to);
        } catch (\Throwable) {
            $from = $to = null;
            $error = 'Format tanggal tidak dikenali. Pilih tanggal dari kalender.';
        }

        if ($from && $to) {
            if ($to->lessThan($from)) {
                $error = 'Tanggal akhir harus sama dengan atau setelah tanggal awal.';
            } elseif ($from->diffInDays($to) + 1 > UtilizationReportService::MAX_DAYS) {
                $error = 'Periode maksimal '.UtilizationReportService::MAX_DAYS.' hari. Persempit rentang tanggal.';
            } else {
                $report = app(UtilizationReportService::class)->report($viewer, $from, $to, $this->unit ?: null);
            }
        }

        return view('facility::livewire.utilization-report', [
            'report' => $report,
            'error' => $error,
            'isLeader' => $viewer->hasRole(Role::PIMPINAN),
            'units' => config('filkomhub.units'),
            'downloadQuery' => array_filter(['dari' => $this->from, 'sampai' => $this->to, 'unit' => $this->unit]),
        ]);
    }
}
