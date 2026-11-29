<?php

namespace App\Modules\Portal\Services;

use App\Core\Models\Role;
use App\Core\Models\User;
use App\Modules\Portal\Domain\ServiceReportAggregator;
use App\Modules\Portal\Models\ServiceUnit;
use App\Modules\Portal\Models\Ticket;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Layanan laporan kinerja layanan per unit tanpa data pribadi pelapor (POR-F-35, POR-AC-15.1, POR-NF-15).
 */
class ServiceReportService
{
    public function __construct(
        private readonly ServiceReportAggregator $aggregator,
        private readonly TicketService $tickets,
    ) {}

    public function canViewReport(User $user): bool
    {
        if ($user->hasRole(Role::ADMIN_PORTAL)) {
            return true;
        }

        return $this->tickets->staffUnitIds($user) !== [];
    }

    /**
     * @return Collection<int, ServiceUnit>
     */
    public function visibleUnitsFor(User $user): Collection
    {
        $query = ServiceUnit::query()->orderBy('code');

        if (! $user->hasRole(Role::ADMIN_PORTAL)) {
            $unitIds = $this->tickets->staffUnitIds($user);
            if ($unitIds === []) {
                return collect();
            }

            $query->whereIn('id', $unitIds);
        }

        return $query->get(['id', 'code', 'name']);
    }

    /**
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
     *
     * @throws AuthorizationException
     */
    public function buildReport(User $actor, ?string $fromDate = null, ?string $toDate = null, ?int $unitId = null): array
    {
        $allowedUnits = $this->visibleUnitsFor($actor);
        if ($allowedUnits->isEmpty()) {
            throw new AuthorizationException('Anda tidak memiliki izin untuk melihat laporan layanan.');
        }

        if ($unitId !== null) {
            if (! $allowedUnits->contains('id', $unitId)) {
                throw new AuthorizationException('Anda tidak memiliki izin untuk melihat unit layanan ini.');
            }

            $targetUnits = $allowedUnits->where('id', $unitId)->values();
        } else {
            $targetUnits = $allowedUnits->values();
        }

        $unitIds = $targetUnits->pluck('id')->all();

        $query = Ticket::query()
            ->select([
                'id',
                'service_unit_id',
                'status',
                'created_at',
                'first_responded_at',
                'resolved_at',
                'sla_breached_at',
            ])
            ->with(['rating:id,ticket_id,score'])
            ->whereIn('service_unit_id', $unitIds);

        if ($fromDate !== null && $fromDate !== '') {
            $query->where('created_at', '>=', Carbon::parse($fromDate)->startOfDay());
        }

        if ($toDate !== null && $toDate !== '') {
            $query->where('created_at', '<=', Carbon::parse($toDate)->endOfDay());
        }

        $ticketPayloads = $query->get()
            ->map(static fn (Ticket $ticket): array => [
                'service_unit_id' => $ticket->service_unit_id,
                'status' => $ticket->status,
                'created_at' => $ticket->created_at,
                'first_responded_at' => $ticket->first_responded_at,
                'resolved_at' => $ticket->resolved_at,
                'sla_breached_at' => $ticket->sla_breached_at,
                'rating_score' => $ticket->rating?->score,
            ])
            ->all();

        $unitPayloads = $targetUnits
            ->map(static fn (ServiceUnit $unit): array => [
                'id' => $unit->id,
                'code' => $unit->code,
                'name' => $unit->name,
            ])
            ->all();

        return $this->aggregator->aggregateByUnit($unitPayloads, $ticketPayloads);
    }

    /**
     * Mengekspor hasil agregasi ke format CSV agregat tanpa PII pelapor.
     *
     * @param  array{rows: list<array<string, mixed>>, summary: array<string, mixed>}  $report
     */
    public function toCsv(array $report): string
    {
        $stream = fopen('php://temp', 'r+b');
        if ($stream === false) {
            return '';
        }

        fwrite($stream, "\xEF\xBB\xBF");

        fputcsv($stream, [
            'Kode Unit',
            'Nama Unit',
            'Total Tiket',
            'Tiket Selesai',
            'Rata-rata Respon Pertama (Jam)',
            'Rata-rata Penyelesaian (Jam)',
            'Patuh SLA',
            'Kepatuhan SLA (%)',
            'Rata-rata Rating',
            'Jumlah Rating',
        ]);

        foreach ($report['rows'] as $row) {
            fputcsv($stream, [
                $row['unit_code'],
                $row['unit_name'],
                $row['total_tickets'],
                $row['resolved_tickets'],
                $row['avg_first_response_hours'] !== null ? number_format((float) $row['avg_first_response_hours'], 2, '.', '') : '-',
                $row['avg_resolution_hours'] !== null ? number_format((float) $row['avg_resolution_hours'], 2, '.', '') : '-',
                $row['sla_compliant_count'],
                $row['sla_compliance_pct'] !== null ? number_format((float) $row['sla_compliance_pct'], 1, '.', '') : '-',
                $row['avg_rating'] !== null ? number_format((float) $row['avg_rating'], 2, '.', '') : '-',
                $row['rating_count'],
            ]);
        }

        $summary = $report['summary'];
        fputcsv($stream, [
            'TOTAL',
            'Ringkasan Keseluruhan',
            $summary['total_tickets'],
            $summary['resolved_tickets'],
            $summary['avg_first_response_hours'] !== null ? number_format((float) $summary['avg_first_response_hours'], 2, '.', '') : '-',
            $summary['avg_resolution_hours'] !== null ? number_format((float) $summary['avg_resolution_hours'], 2, '.', '') : '-',
            $summary['sla_compliant_count'],
            $summary['sla_compliance_pct'] !== null ? number_format((float) $summary['sla_compliance_pct'], 1, '.', '') : '-',
            $summary['avg_rating'] !== null ? number_format((float) $summary['avg_rating'], 2, '.', '') : '-',
            $summary['rating_count'],
        ]);

        rewind($stream);
        $csv = stream_get_contents($stream);
        fclose($stream);

        return $csv === false ? '' : $csv;
    }
}
