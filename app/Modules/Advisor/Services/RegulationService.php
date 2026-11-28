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
        $date = ($on ?? now())->toDateString();

        $param = RegulationParam::query()
            ->where('key', $key)
            ->whereDate('effective_from', '<=', $date)
            ->where(fn ($q) => $q->whereNull('effective_until')->orWhereDate('effective_until', '>=', $date))
            ->orderByDesc('effective_from')
            ->first();

        return $param?->value ?? $default;
    }
}
