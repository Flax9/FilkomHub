<?php

namespace App\Modules\Facility\Livewire;

use App\Core\Models\User;
use App\Modules\Facility\FacilityAccess;
use App\Modules\Facility\Models\DamageReport;
use App\Modules\Facility\Services\BookingRejected;
use App\Modules\Facility\Services\DamageReportService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Antrean laporan kerusakan untuk petugas pemeliharaan (FAC-UC-14; FAC-AC-08.2 s.d. 08.4).
 */
#[Layout('layouts.app')]
#[Title('Antrean perbaikan')]
class MaintenanceQueue extends Component
{
    #[Url]
    public string $tab = 'aktif';

    public function setTab(string $tab): void
    {
        $this->tab = $tab === 'riwayat' ? 'riwayat' : 'aktif';
        $this->resetErrorBag();
    }

    public function setStatus(int $reportId, string $status, DamageReportService $reports): void
    {
        $report = $this->find($reportId);

        try {
            $report = $reports->updateStatus(auth()->user(), $report, $status);
        } catch (BookingRejected $e) {
            $this->addError("report-{$reportId}", $e->firstMessage());

            return;
        }

        $this->dispatch('toast', message: "Laporan {$report->code()} kini {$status}. Pelapor sudah diberi tahu.");
    }

    public function close(int $reportId, DamageReportService $reports): void
    {
        $report = $this->find($reportId);

        try {
            $report = $reports->close(auth()->user(), $report);
        } catch (BookingRejected $e) {
            $this->addError("report-{$reportId}", $e->firstMessage());

            return;
        }

        $this->dispatch('toast', message: "Laporan {$report->code()} ditutup dan pindah ke riwayat.");
    }

    public function render(): View
    {
        $service = app(DamageReportService::class);
        $active = $service->forOfficer();
        $list = $this->tab === 'riwayat' ? $service->forOfficer(closed: true) : $active;

        return view('facility::livewire.maintenance-queue', [
            'list' => $list,
            'activeCount' => $active->count(),
            'newCount' => $active->where('status', DamageReport::STATUS_BARU)->count(),
            'reporters' => User::query()->whereIn('id', $list->pluck('reporter_user_id')->unique())->pluck('name', 'id'),
        ]);
    }

    private function find(int $reportId): DamageReport
    {
        $report = DamageReport::query()->find($reportId);
        if (! $report) {
            FacilityAccess::deny('damage_report', $reportId);
        }

        return $report;
    }
}
