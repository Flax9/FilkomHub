<?php

namespace App\Modules\Portal\Livewire;

use App\Modules\Portal\Services\ServiceReportService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Laporan kinerja layanan per unit dan ekspor CSV agregat tanpa PII pelapor (SCR-35, POR-F-35, POR-NF-15).
 */
#[Layout('layouts.app')]
#[Title('Laporan layanan')]
class ServiceReport extends Component
{
    public string $fromDate = '';

    public string $toDate = '';

    public string $unitId = '';

    public function mount(ServiceReportService $reports): void
    {
        $user = Auth::user();
        abort_if($user === null || ! $reports->canViewReport($user), 403);

        $this->fromDate = now()->subDays(29)->toDateString();
        $this->toDate = now()->toDateString();
    }

    public function applyPreset(string $preset): void
    {
        if ($preset === '7d') {
            $this->fromDate = now()->subDays(6)->toDateString();
            $this->toDate = now()->toDateString();

            return;
        }

        if ($preset === '30d') {
            $this->fromDate = now()->subDays(29)->toDateString();
            $this->toDate = now()->toDateString();

            return;
        }

        if ($preset === '90d') {
            $this->fromDate = now()->subDays(89)->toDateString();
            $this->toDate = now()->toDateString();

            return;
        }

        $this->fromDate = '';
        $this->toDate = '';
    }

    public function render(ServiceReportService $reports): View
    {
        $user = Auth::user();
        abort_if($user === null || ! $reports->canViewReport($user), 403);

        $units = $reports->visibleUnitsFor($user);
        $selectedUnitId = $this->unitId !== '' ? (int) $this->unitId : null;
        abort_if($selectedUnitId !== null && ! $units->contains('id', $selectedUnitId), 403);

        $report = $reports->buildReport(
            $user,
            $this->fromDate !== '' ? $this->fromDate : null,
            $this->toDate !== '' ? $this->toDate : null,
            $selectedUnitId,
        );

        $csvQuery = array_filter([
            'dari' => $this->fromDate,
            'sampai' => $this->toDate,
            'unit' => $this->unitId,
        ], static fn (string $value): bool => $value !== '');

        return view('portal::livewire.service-report', [
            'units' => $units,
            'rows' => $report['rows'],
            'summary' => $report['summary'],
            'chatbotSummary' => $report['chatbot_summary'],
            'openTriageCount' => $report['open_triage_count'],
            'csvUrl' => route('portal.manage.reports.csv', $csvQuery),
        ]);
    }
}
