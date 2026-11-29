<?php

namespace App\Modules\Advisor\Livewire;

use App\Modules\Advisor\Models\RegulationParam;
use App\Modules\Advisor\Services\RegulationAdminService;
use App\Modules\Advisor\Services\RegulationService;
use App\Modules\Advisor\Support\ValidationMessages;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Parameter regulasi (ADV-UC-10, SCR-24). Hanya Staf Akademik (route role:staf_akademik).
 */
#[Layout('layouts.app')]
#[Title('Parameter regulasi')]
class RegulationPage extends Component
{
    /** @var list<array{min_ip: string|float, max_credits: string|int}> */
    public array $creditLimits = [];

    public string|int $creditsPerSemester = 18;

    public string|float $ewMinIp = 2.0;

    public string|int $ewCreditsBehind = 12;

    public string|int $ewSemestersLeft = 2;

    public string $effectiveFrom = '';

    public function mount(RegulationService $regulations): void
    {
        $this->creditLimits = $regulations->value(RegulationParam::KEY_CREDIT_LIMITS, default: []);
        $this->creditsPerSemester = $regulations->value(RegulationParam::KEY_CREDITS_PER_SEMESTER, default: 18);
        $ew = $regulations->value('ambang_early_warning', default: []);
        $this->ewMinIp = $ew['ip_semester_min'] ?? 2.0;
        $this->ewCreditsBehind = $ew['sks_tertinggal'] ?? 12;
        $this->ewSemestersLeft = $ew['sisa_semester'] ?? 2;
        $this->effectiveFrom = now()->toDateString();
    }

    public function saveCreditLimits(RegulationAdminService $admin): void
    {
        $this->validate([
            'effectiveFrom' => ['required', 'date'],
            'creditLimits' => ['required', 'array', 'min:1'],
            'creditLimits.*.min_ip' => ['required', 'numeric', 'between:0,4'],
            'creditLimits.*.max_credits' => ['required', 'integer', 'between:1,30'],
        ], ValidationMessages::id(), ['effectiveFrom' => 'tanggal berlaku', 'creditLimits' => 'batas SKS', 'creditLimits.*.min_ip' => 'IP minimal', 'creditLimits.*.max_credits' => 'batas SKS']);

        $rows = collect($this->creditLimits)
            ->map(fn ($r) => ['min_ip' => round((float) $r['min_ip'], 2), 'max_credits' => (int) $r['max_credits']])
            ->sortByDesc('min_ip')->values()->all();

        $this->store($admin, RegulationParam::KEY_CREDIT_LIMITS, $rows);
    }

    public function saveCreditsPerSemester(RegulationAdminService $admin): void
    {
        $this->validate([
            'effectiveFrom' => ['required', 'date'],
            'creditsPerSemester' => ['required', 'integer', 'between:1,30'],
        ], ValidationMessages::id(), ['effectiveFrom' => 'tanggal berlaku', 'creditsPerSemester' => 'target SKS']);

        $this->store($admin, RegulationParam::KEY_CREDITS_PER_SEMESTER, (int) $this->creditsPerSemester);
    }

    public function saveEarlyWarning(RegulationAdminService $admin): void
    {
        $this->validate([
            'effectiveFrom' => ['required', 'date'],
            'ewMinIp' => ['required', 'numeric', 'between:0,4'],
            'ewCreditsBehind' => ['required', 'integer', 'between:1,60'],
            'ewSemestersLeft' => ['required', 'integer', 'between:1,14'],
        ], ValidationMessages::id(), [
            'effectiveFrom' => 'tanggal berlaku', 'ewMinIp' => 'IP semester', 'ewCreditsBehind' => 'SKS tertinggal', 'ewSemestersLeft' => 'sisa semester',
        ]);

        $this->store($admin, 'ambang_early_warning', [
            'ip_semester_min' => round((float) $this->ewMinIp, 2),
            'sks_tertinggal' => (int) $this->ewCreditsBehind,
            'sisa_semester' => (int) $this->ewSemestersLeft,
        ]);
    }

    public function addLimitRow(): void
    {
        $this->creditLimits[] = ['min_ip' => '', 'max_credits' => ''];
    }

    public function removeLimitRow(int $index): void
    {
        unset($this->creditLimits[$index]);
        $this->creditLimits = array_values($this->creditLimits);
    }

    public function render(RegulationAdminService $admin): View
    {
        return view('advisor::livewire.regulation', [
            'histories' => collect(RegulationAdminService::MANAGED_KEYS)->map(fn ($label, $key) => [
                'label' => $label,
                'versions' => $admin->history($key),
            ]),
        ]);
    }

    private function store(RegulationAdminService $admin, string $key, mixed $value): void
    {
        $date = CarbonImmutable::parse($this->effectiveFrom);
        $admin->addVersion($key, $value, $date, (int) auth()->id());

        $when = $date->isFuture() ? 'terjadwal berlaku '.$date->translatedFormat('d F Y') : 'berlaku mulai hari ini';
        $this->dispatch('toast', message: "Parameter disimpan, {$when}");
    }
}
