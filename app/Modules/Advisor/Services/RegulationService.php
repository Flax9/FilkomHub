<?php

namespace App\Modules\Advisor\Services;

use App\Modules\Advisor\Models\RegulationParam;
use Carbon\CarbonInterface;

/**
 * Membaca parameter regulasi yang berlaku pada suatu tanggal (ADV-F-13, ADV-AC-07.2):
 * versi dengan effective_from terbaru yang tidak melewati tanggal itu.
 */
class RegulationService
{
    public function value(string $key, ?CarbonInterface $on = null, mixed $default = null): mixed
    {
        return $this->active($key, $on)?->value ?? $default;
    }

    /** Versi parameter yang berlaku pada tanggal itu (dipakai bila id versinya perlu dicatat). */
    public function active(string $key, ?CarbonInterface $on = null): ?RegulationParam
    {
        $date = ($on ?? now())->toDateString();

        return RegulationParam::query()
            ->where('key', $key)
            ->whereDate('effective_from', '<=', $date)
            ->where(fn ($q) => $q->whereNull('effective_until')->orWhereDate('effective_until', '>=', $date))
            ->orderByDesc('effective_from')
            ->first();
    }
}
