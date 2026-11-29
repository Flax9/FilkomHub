<?php

namespace Tests\Modules\Portal\Unit;

use App\Modules\Portal\Domain\ServiceReportAggregator;
use App\Modules\Portal\Models\Ticket;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\TestCase;

class ServiceReportAggregatorTest extends TestCase
{
    public function test_agregasi_metrik_per_unit_dan_ringkasan_keseluruhan(): void
    {
        $aggregator = new ServiceReportAggregator;
        $base = CarbonImmutable::parse('2026-11-10 08:00:00');

        $units = [
            ['id' => 1, 'code' => 'LAY-01', 'name' => 'Layanan Akademik'],
            ['id' => 2, 'code' => 'LAY-03', 'name' => 'Keuangan'],
            ['id' => 3, 'code' => 'LAY-05', 'name' => 'PSIK'],
        ];

        $tickets = [
            [
                'service_unit_id' => 1,
                'status' => Ticket::STATUS_SELESAI,
                'created_at' => $base,
                'first_responded_at' => $base->addHours(2),
                'resolved_at' => $base->addHours(10),
                'sla_breached_at' => null,
                'rating_score' => 5,
            ],
            [
                'service_unit_id' => 1,
                'status' => Ticket::STATUS_DIPROSES,
                'created_at' => $base,
                'first_responded_at' => $base->addHours(4),
                'resolved_at' => null,
                'sla_breached_at' => $base->addHours(49),
                'rating_score' => null,
            ],
            [
                'service_unit_id' => 2,
                'status' => Ticket::STATUS_SELESAI,
                'created_at' => $base,
                'first_responded_at' => $base->addHours(1),
                'resolved_at' => $base->addHours(5),
                'sla_breached_at' => null,
                'rating_score' => 4,
            ],
            [
                // Tiket tanpa unit (menunggu triase) tidak ikut bucket unit
                'service_unit_id' => null,
                'status' => Ticket::STATUS_DIAJUKAN,
                'created_at' => $base,
                'first_responded_at' => null,
                'resolved_at' => null,
                'sla_breached_at' => null,
                'rating_score' => null,
            ],
        ];

        $result = $aggregator->aggregateByUnit($units, $tickets);

        $lay01 = $result['rows'][0];
        $this->assertSame('LAY-01', $lay01['unit_code']);
        $this->assertSame(2, $lay01['total_tickets']);
        $this->assertSame(1, $lay01['resolved_tickets']);
        $this->assertSame(3.0, $lay01['avg_first_response_hours']);
        $this->assertSame(10.0, $lay01['avg_resolution_hours']);
        $this->assertSame(1, $lay01['sla_compliant_count']);
        $this->assertSame(50.0, $lay01['sla_compliance_pct']);
        $this->assertSame(5.0, $lay01['avg_rating']);
        $this->assertSame(1, $lay01['rating_count']);

        $lay03 = $result['rows'][1];
        $this->assertSame(1, $lay03['total_tickets']);
        $this->assertSame(100.0, $lay03['sla_compliance_pct']);
        $this->assertSame(4.0, $lay03['avg_rating']);

        // Unit tanpa tiket menghasilkan sla_compliance_pct null
        $lay05 = $result['rows'][2];
        $this->assertSame(0, $lay05['total_tickets']);
        $this->assertNull($lay05['sla_compliance_pct']);
        $this->assertNull($lay05['avg_first_response_hours']);
        $this->assertNull($lay05['avg_rating']);

        $summary = $result['summary'];
        $this->assertSame(3, $summary['total_tickets']);
        $this->assertSame(2, $summary['resolved_tickets']);
        $this->assertSame(2.33, $summary['avg_first_response_hours']);
        $this->assertSame(7.5, $summary['avg_resolution_hours']);
        $this->assertSame(66.7, $summary['sla_compliance_pct']);
        $this->assertSame(4.5, $summary['avg_rating']);
        $this->assertSame(2, $summary['rating_count']);
    }
}
