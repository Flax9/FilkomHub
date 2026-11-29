<?php

namespace App\Modules\Portal\Domain;

use App\Modules\Portal\Models\Ticket;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * Mengagregasi metrik kinerja layanan per unit layanan tanpa data pribadi pelapor (POR-F-35, POR-NF-15).
 */
final class ServiceReportAggregator
{
    /**
     * Menghitung ringkasan kinerja per unit layanan serta total keseluruhan.
     *
     * @param  list<array{id: int, code: string, name: string}>  $units
     * @param  list<array{
     *     service_unit_id: int|null,
     *     status: string,
     *     created_at: CarbonInterface|string|null,
     *     first_responded_at: CarbonInterface|string|null,
     *     resolved_at: CarbonInterface|string|null,
     *     sla_breached_at: CarbonInterface|string|null,
     *     rating_score: int|float|null
     * }>  $tickets
     * @return array{
     *     rows: list<array{
     *         unit_id: int,
     *         unit_code: string,
     *         unit_name: string,
     *         total_tickets: int,
     *         resolved_tickets: int,
     *         avg_first_response_hours: float|null,
     *         avg_resolution_hours: float|null,
     *         sla_compliant_count: int,
     *         sla_compliance_pct: float|null,
     *         avg_rating: float|null,
     *         rating_count: int
     *     }>,
     *     summary: array{
     *         total_tickets: int,
     *         resolved_tickets: int,
     *         avg_first_response_hours: float|null,
     *         avg_resolution_hours: float|null,
     *         sla_compliant_count: int,
     *         sla_compliance_pct: float|null,
     *         avg_rating: float|null,
     *         rating_count: int
     *     }
     * }
     */
    public function aggregateByUnit(array $units, array $tickets): array
    {
        $buckets = [];
        foreach ($units as $unit) {
            $buckets[$unit['id']] = $this->emptyBucket($unit['id'], $unit['code'], $unit['name']);
        }

        $overall = $this->emptyBucket(0, 'ALL', 'Semua Unit');

        foreach ($tickets as $ticket) {
            $unitId = $ticket['service_unit_id'] ?? null;
            if ($unitId === null || ! isset($buckets[$unitId])) {
                continue;
            }

            $this->accumulate($buckets[$unitId], $ticket);
            $this->accumulate($overall, $ticket);
        }

        $rows = [];
        foreach ($buckets as $bucket) {
            $rows[] = $this->finalize($bucket);
        }

        return [
            'rows' => $rows,
            'summary' => $this->finalizeSummary($overall),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function emptyBucket(int $unitId, string $code, string $name): array
    {
        return [
            'unit_id' => $unitId,
            'unit_code' => $code,
            'unit_name' => $name,
            'total_tickets' => 0,
            'resolved_tickets' => 0,
            'first_response_sum' => 0.0,
            'first_response_count' => 0,
            'resolution_sum' => 0.0,
            'resolution_count' => 0,
            'sla_compliant_count' => 0,
            'rating_sum' => 0.0,
            'rating_count' => 0,
            'service_type_counts' => [
                Ticket::SERVICE_TYPE_PERTANYAAN => 0,
                Ticket::SERVICE_TYPE_BANTUAN => 0,
                Ticket::SERVICE_TYPE_KELUHAN => 0,
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $bucket
     * @param  array<string, mixed>  $ticket
     */
    private function accumulate(array &$bucket, array $ticket): void
    {
        $bucket['total_tickets']++;

        $serviceType = $ticket['service_type'] ?? null;
        if (is_string($serviceType) && $serviceType !== '') {
            $bucket['service_type_counts'][$serviceType] = ($bucket['service_type_counts'][$serviceType] ?? 0) + 1;
        }

        $isResolved = $ticket['status'] === Ticket::STATUS_SELESAI
            || $ticket['resolved_at'] !== null;
        if ($isResolved) {
            $bucket['resolved_tickets']++;
        }

        if ($ticket['sla_breached_at'] === null) {
            $bucket['sla_compliant_count']++;
        }

        $createdAt = $this->toCarbon($ticket['created_at'] ?? null);
        $firstRespondedAt = $this->toCarbon($ticket['first_responded_at'] ?? null);
        $resolvedAt = $this->toCarbon($ticket['resolved_at'] ?? null);

        if ($createdAt !== null && $firstRespondedAt !== null) {
            $hours = max(0.0, $createdAt->diffInMinutes($firstRespondedAt) / 60);
            $bucket['first_response_sum'] += $hours;
            $bucket['first_response_count']++;
        }

        if ($createdAt !== null && $resolvedAt !== null) {
            $hours = max(0.0, $createdAt->diffInMinutes($resolvedAt) / 60);
            $bucket['resolution_sum'] += $hours;
            $bucket['resolution_count']++;
        }

        $rating = $ticket['rating_score'] ?? null;
        if ($rating !== null) {
            $bucket['rating_sum'] += (float) $rating;
            $bucket['rating_count']++;
        }
    }

    /**
     * @param  array<string, mixed>  $bucket
     * @return array{
     *     unit_id: int,
     *     unit_code: string,
     *     unit_name: string,
     *     total_tickets: int,
     *     resolved_tickets: int,
     *     avg_first_response_hours: float|null,
     *     avg_resolution_hours: float|null,
     *     sla_compliant_count: int,
     *     sla_compliance_pct: float|null,
     *     avg_rating: float|null,
     *     rating_count: int
     * }
     */
    private function finalize(array $bucket): array
    {
        return [
            'unit_id' => $bucket['unit_id'],
            'unit_code' => $bucket['unit_code'],
            'unit_name' => $bucket['unit_name'],
            ...$this->finalizeSummary($bucket),
        ];
    }

    /**
     * @param  array<string, mixed>  $bucket
     * @return array{
     *     total_tickets: int,
     *     resolved_tickets: int,
     *     avg_first_response_hours: float|null,
     *     avg_resolution_hours: float|null,
     *     sla_compliant_count: int,
     *     sla_compliance_pct: float|null,
     *     avg_rating: float|null,
     *     rating_count: int
     * }
     */
    private function finalizeSummary(array $bucket): array
    {
        $total = $bucket['total_tickets'];

        return [
            'total_tickets' => $total,
            'resolved_tickets' => $bucket['resolved_tickets'],
            'avg_first_response_hours' => $bucket['first_response_count'] > 0
                ? round($bucket['first_response_sum'] / $bucket['first_response_count'], 2)
                : null,
            'avg_resolution_hours' => $bucket['resolution_count'] > 0
                ? round($bucket['resolution_sum'] / $bucket['resolution_count'], 2)
                : null,
            'sla_compliant_count' => $bucket['sla_compliant_count'],
            'sla_compliance_pct' => $total > 0
                ? round(($bucket['sla_compliant_count'] / $total) * 100, 1)
                : null,
            'avg_rating' => $bucket['rating_count'] > 0
                ? round($bucket['rating_sum'] / $bucket['rating_count'], 2)
                : null,
            'rating_count' => $bucket['rating_count'],
            'service_type_counts' => $bucket['service_type_counts'],
        ];
    }

    private function toCarbon(CarbonInterface|string|null $value): ?CarbonInterface
    {
        if ($value === null) {
            return null;
        }

        if ($value instanceof CarbonInterface) {
            return $value;
        }

        return Carbon::parse($value);
    }
}
