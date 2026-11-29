<?php

namespace App\Modules\Portal\Domain;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Aturan murni routing tiket, pengalihan ke Facility, routing departemen sesuai prodi,
 * perhitungan tenggat SLA (hari kerja), dan deteksi lewat SLA
 * (POR-F-24, F-25, F-27, F-28, F-38, F-39).
 */
final class TicketRouter
{
    /**
     * @param  array{redirect_url?: ?string, redirect_label?: ?string, route_by_prodi?: bool}  $category
     * @param  list<array{service_unit_id: ?int, prodi: ?string, sla_business_days: int, sla_hours: int, is_active: bool}>  $rules
     * @return array{
     *     redirect_url: ?string,
     *     redirect_label: ?string,
     *     service_unit_id: ?int,
     *     sla_business_days: int,
     *     sla_hours: int,
     *     needs_triage: bool
     * }
     */
    public function resolve(array $category, array $rules, ?string $requesterProdi = null): array
    {
        if (! empty($category['redirect_url'])) {
            return [
                'redirect_url' => (string) $category['redirect_url'],
                'redirect_label' => ! empty($category['redirect_label']) ? (string) $category['redirect_label'] : null,
                'service_unit_id' => null,
                'sla_business_days' => 0,
                'sla_hours' => 0,
                'needs_triage' => false,
            ];
        }

        $activeRules = array_values(array_filter($rules, fn (array $r) => ($r['is_active'] ?? true) === true));
        $matchedRule = null;

        if (! empty($category['route_by_prodi']) && $requesterProdi !== null && $requesterProdi !== '') {
            foreach ($activeRules as $rule) {
                if (($rule['prodi'] ?? null) === $requesterProdi) {
                    $matchedRule = $rule;
                    break;
                }
            }

            if ($matchedRule === null) {
                foreach ($activeRules as $rule) {
                    $ruleProdi = $rule['prodi'] ?? null;
                    if ($ruleProdi !== null && isset(AudienceResolver::DEPARTMENTS[$ruleProdi]) && in_array($requesterProdi, AudienceResolver::DEPARTMENTS[$ruleProdi], true)) {
                        $matchedRule = $rule;
                        break;
                    }
                }
            }
        }

        if ($matchedRule === null) {
            foreach ($activeRules as $rule) {
                if (($rule['prodi'] ?? null) === null || $rule['prodi'] === '') {
                    $matchedRule = $rule;
                    break;
                }
            }
        }

        $serviceUnitId = $matchedRule['service_unit_id'] ?? null;
        $slaDays = (int) ($matchedRule['sla_business_days'] ?? 3);
        $slaHours = (int) ($matchedRule['sla_hours'] ?? ($slaDays * 24));

        return [
            'redirect_url' => null,
            'redirect_label' => null,
            'service_unit_id' => $serviceUnitId !== null ? (int) $serviceUnitId : null,
            'sla_business_days' => $slaDays,
            'sla_hours' => $slaHours,
            'needs_triage' => $serviceUnitId === null,
        ];
    }

    public function calculateSlaDeadline(CarbonInterface $createdAt, int $businessDays, array $holidayDates = []): CarbonImmutable
    {
        $cursor = $createdAt->toImmutable();
        $remaining = max(0, $businessDays);
        $holidayLookup = $holidayDates !== [] ? array_flip($holidayDates) : [];

        while ($remaining > 0) {
            $cursor = $cursor->addDay();
            if (! $cursor->isWeekend() && ! isset($holidayLookup[$cursor->format('Y-m-d')])) {
                $remaining--;
            }
        }

        return $cursor;
    }

    public function isSlaBreached(string $status, ?CarbonInterface $slaDueAt, ?CarbonInterface $now = null): bool
    {
        if ($status === 'Selesai' || $slaDueAt === null) {
            return false;
        }

        $ref = $now ?? CarbonImmutable::now();

        return $ref->greaterThan($slaDueAt);
    }
}
