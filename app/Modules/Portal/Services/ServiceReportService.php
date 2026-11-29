<?php

namespace App\Modules\Portal\Services;

use App\Core\Models\Role;
use App\Core\Models\User;
use App\Modules\Portal\Domain\ServiceReportAggregator;
use App\Modules\Portal\Models\ChatbotLog;
use App\Modules\Portal\Models\Faq;
use App\Modules\Portal\Models\ServiceUnit;
use App\Modules\Portal\Models\Ticket;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Layanan laporan kinerja layanan per unit dan ringkasan self-service KB/Chatbot
 * tanpa data pribadi pelapor (POR-F-35, POR-AC-15.1, POR-NF-15).
 */
class ServiceReportService
{
    public function __construct(
        private readonly ServiceReportAggregator $aggregator,
        private readonly TicketService $tickets,
    ) {}

    public function canViewReport(User $user): bool
    {
        if ($user->hasRole(Role::ADMIN_PORTAL) || $user->hasRole(Role::PIMPINAN)) {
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

        if (! $user->hasRole(Role::ADMIN_PORTAL) && ! $user->hasRole(Role::PIMPINAN)) {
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
     *     rows: list<array<string, mixed>>,
     *     summary: array<string, mixed>,
     *     chatbot_summary: array{
     *         chatbot_total: int,
     *         helpful_pct: float|null,
     *         converted_count: int,
     *         deflection_pct: float|null,
     *         top_faqs: list<array{id: int, question: string, service_unit_id: ?int, view_count: int, helpful_count: int, not_helpful_count: int}>
     *     },
     *     open_triage_count: int|null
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
                'service_type',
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
                'service_type' => $ticket->service_type,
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

        $aggregated = $this->aggregator->aggregateByUnit($unitPayloads, $ticketPayloads);

        $isAdminUnfiltered = $actor->hasRole(Role::ADMIN_PORTAL) && $unitId === null;
        $chatbotSummary = $this->buildChatbotSummary($unitIds, $isAdminUnfiltered, $fromDate, $toDate);

        $openTriageCount = $actor->hasRole(Role::ADMIN_PORTAL)
            ? Ticket::query()
                ->whereNull('service_unit_id')
                ->where('status', '!=', Ticket::STATUS_SELESAI)
                ->count()
            : null;

        return [
            ...$aggregated,
            'chatbot_summary' => $chatbotSummary,
            'open_triage_count' => $openTriageCount,
        ];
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

    /**
     * @param  list<int>  $unitIds
     * @return array{
     *     chatbot_total: int,
     *     helpful_pct: float|null,
     *     converted_count: int,
     *     deflection_pct: float|null,
     *     top_faqs: list<array{id: int, question: string, service_unit_id: ?int, view_count: int, helpful_count: int, not_helpful_count: int}>
     * }
     */
    private function buildChatbotSummary(array $unitIds, bool $includeUnscopedForAdmin, ?string $fromDate, ?string $toDate): array
    {
        $logQuery = ChatbotLog::query();

        if (! $includeUnscopedForAdmin) {
            $logQuery->whereHas('matchedFaq', fn ($q) => $q->whereIn('service_unit_id', $unitIds));
        }

        if ($fromDate !== null && $fromDate !== '') {
            $logQuery->where('created_at', '>=', Carbon::parse($fromDate)->startOfDay());
        }

        if ($toDate !== null && $toDate !== '') {
            $logQuery->where('created_at', '<=', Carbon::parse($toDate)->endOfDay());
        }

        $chatbotTotal = (clone $logQuery)->count();
        $helpfulRated = (clone $logQuery)->whereNotNull('helpful')->count();
        $helpfulYes = (clone $logQuery)->where('helpful', true)->count();
        $convertedCount = (clone $logQuery)->whereNotNull('converted_to_ticket_id')->count();

        $topFaqs = Faq::query()
            ->where('is_active', true)
            ->when(! $includeUnscopedForAdmin, fn ($q) => $q->whereIn('service_unit_id', $unitIds))
            ->orderByDesc('view_count')
            ->orderByDesc('helpful_count')
            ->limit(5)
            ->get(['id', 'question', 'service_unit_id', 'view_count', 'helpful_count', 'not_helpful_count'])
            ->map(static fn (Faq $faq): array => [
                'id' => (int) $faq->id,
                'question' => (string) $faq->question,
                'service_unit_id' => $faq->service_unit_id !== null ? (int) $faq->service_unit_id : null,
                'view_count' => (int) ($faq->getAttribute('view_count') ?? 0),
                'helpful_count' => (int) ($faq->getAttribute('helpful_count') ?? 0),
                'not_helpful_count' => (int) ($faq->getAttribute('not_helpful_count') ?? 0),
            ])
            ->all();

        return [
            'chatbot_total' => $chatbotTotal,
            'helpful_pct' => $helpfulRated > 0 ? round(($helpfulYes / $helpfulRated) * 100, 1) : null,
            'converted_count' => $convertedCount,
            'deflection_pct' => $chatbotTotal > 0 ? round((($chatbotTotal - $convertedCount) / $chatbotTotal) * 100, 1) : null,
            'top_faqs' => $topFaqs,
        ];
    }
}
