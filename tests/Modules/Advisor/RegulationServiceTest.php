<?php

namespace Tests\Modules\Advisor;

use App\Modules\Advisor\Models\RegulationParam;
use App\Modules\Advisor\Services\RegulationService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Parameter regulasi berversi tanggal (ADV-AC-07.1, ADV-AC-07.2).
 */
class RegulationServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_aturan_lama_berlaku_sebelum_tanggal_aturan_baru(): void
    {
        RegulationParam::query()->create(['key' => 'target_sks_per_semester', 'value' => 18, 'effective_from' => '2020-08-01']);
        RegulationParam::query()->create(['key' => 'target_sks_per_semester', 'value' => 20, 'effective_from' => '2027-02-01']);

        $service = app(RegulationService::class);

        $this->assertSame(18, $service->value('target_sks_per_semester', CarbonImmutable::parse('2026-11-28')));
        $this->assertSame(20, $service->value('target_sks_per_semester', CarbonImmutable::parse('2027-02-01')));
    }

    public function test_aturan_yang_sudah_berakhir_tidak_dipakai(): void
    {
        RegulationParam::query()->create([
            'key' => 'ambang', 'value' => 1, 'effective_from' => '2020-01-01', 'effective_until' => '2021-12-31',
        ]);

        $this->assertSame('bawaan', app(RegulationService::class)->value('ambang', CarbonImmutable::parse('2026-01-01'), 'bawaan'));
    }
}
