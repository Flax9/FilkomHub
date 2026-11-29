<?php

namespace Tests\Modules\Portal\Unit;

use App\Modules\Portal\Domain\TicketRouter;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\TestCase;

class TicketRouterTest extends TestCase
{
    public function test_routing_standar_ke_unit_dan_triase_untuk_lainnya(): void
    {
        $router = new TicketRouter;

        $ukt = $router->resolve(
            ['redirect_url' => null, 'route_by_prodi' => false],
            [['service_unit_id' => 3, 'prodi' => null, 'sla_business_days' => 2, 'sla_hours' => 48, 'is_active' => true]],
        );

        $this->assertSame(3, $ukt['service_unit_id']);
        $this->assertFalse($ukt['needs_triage']);
        $this->assertSame(2, $ukt['sla_business_days']);

        $lainnya = $router->resolve(
            ['redirect_url' => null, 'route_by_prodi' => false],
            [['service_unit_id' => null, 'prodi' => null, 'sla_business_days' => 3, 'sla_hours' => 72, 'is_active' => true]],
        );

        $this->assertNull($lainnya['service_unit_id']);
        $this->assertTrue($lainnya['needs_triage']);
    }

    public function test_pengalihan_ke_facility_tanpa_membuat_tiket_dan_routing_departemen(): void
    {
        $router = new TicketRouter;

        $ruang = $router->resolve(
            ['redirect_url' => '/facility', 'redirect_label' => 'Pinjam ruang di Facility', 'route_by_prodi' => false],
            [],
        );

        $this->assertSame('/facility', $ruang['redirect_url']);
        $this->assertNull($ruang['service_unit_id']);

        $deptRules = [
            ['service_unit_id' => 8, 'prodi' => 'Teknik Informatika', 'sla_business_days' => 2, 'sla_hours' => 48, 'is_active' => true],
            ['service_unit_id' => 9, 'prodi' => 'Sistem Informasi', 'sla_business_days' => 2, 'sla_hours' => 48, 'is_active' => true],
        ];

        $siStudent = $router->resolve(['redirect_url' => null, 'route_by_prodi' => true], $deptRules, 'Sistem Informasi');
        $this->assertSame(9, $siStudent['service_unit_id']);

        $mikStudent = $router->resolve(['redirect_url' => null, 'route_by_prodi' => true], $deptRules, 'Magister Ilmu Komputer');
        $this->assertSame(8, $mikStudent['service_unit_id']);

        $msiStudent = $router->resolve(['redirect_url' => null, 'route_by_prodi' => true], $deptRules, 'Magister Sistem Informasi');
        $this->assertSame(9, $msiStudent['service_unit_id']);

        $otherProdi = $router->resolve(
            ['redirect_url' => null, 'route_by_prodi' => true],
            [...$deptRules, ['service_unit_id' => null, 'prodi' => null, 'sla_business_days' => 3, 'sla_hours' => 72, 'is_active' => true]],
            null,
        );
        $this->assertNull($otherProdi['service_unit_id']);
        $this->assertTrue($otherProdi['needs_triage']);
    }

    public function test_perhitungan_sla_hari_kerja_melewati_akhir_pekan_dan_deteksi_lewat_sla(): void
    {
        $router = new TicketRouter;

        // Jumat 27 Nov 2026 + 2 hari kerja -> Selasa 1 Des 2026
        $friday = CarbonImmutable::parse('2026-11-27 10:00:00');
        $due = $router->calculateSlaDeadline($friday, 2);

        $this->assertSame('2026-12-01 10:00:00', $due->format('Y-m-d H:i:s'));
        $this->assertFalse($router->isSlaBreached('Diproses', $due, CarbonImmutable::parse('2026-12-01 09:00:00')));
        $this->assertTrue($router->isSlaBreached('Diproses', $due, CarbonImmutable::parse('2026-12-01 10:01:00')));
        $this->assertFalse($router->isSlaBreached('Selesai', $due, CarbonImmutable::parse('2026-12-05 10:01:00')));
    }

    public function test_perhitungan_sla_melewati_tanggal_libur_multihari(): void
    {
        $router = new TicketRouter;

        // Jumat 27 Nov 2026 + 2 hari kerja dengan libur Senin 30 Nov & Selasa 1 Des -> Kamis 3 Des 2026
        $friday = CarbonImmutable::parse('2026-11-27 10:00:00');
        $due = $router->calculateSlaDeadline($friday, 2, ['2026-11-30', '2026-12-01']);

        $this->assertSame('2026-12-03 10:00:00', $due->format('Y-m-d H:i:s'));
    }
}
