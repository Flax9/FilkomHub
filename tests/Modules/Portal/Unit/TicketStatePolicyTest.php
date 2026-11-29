<?php

namespace Tests\Modules\Portal\Unit;

use App\Modules\Portal\Domain\TicketStatePolicy;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\TestCase;

class TicketStatePolicyTest extends TestCase
{
    public function test_transisi_status_tiket_valid(): void
    {
        $policy = new TicketStatePolicy;

        $this->assertTrue($policy->canTransition('Diajukan', 'Diproses'));
        $this->assertTrue($policy->canTransition('Diproses', 'Selesai'));
        $this->assertFalse($policy->canTransition('Diajukan', 'Selesai'));
        $this->assertFalse($policy->canTransition('Selesai', 'Diproses'));
    }

    public function test_buka_kembali_maksimal_tujuh_hari_dan_rating_sekali(): void
    {
        $policy = new TicketStatePolicy;
        $resolved = CarbonImmutable::parse('2026-11-20 10:00:00');

        $this->assertTrue($policy->canReopen('Selesai', $resolved, CarbonImmutable::parse('2026-11-27 10:00:00')));
        $this->assertFalse($policy->canReopen('Selesai', $resolved, CarbonImmutable::parse('2026-11-27 10:01:00')));
        $this->assertFalse($policy->canReopen('Diproses', $resolved, CarbonImmutable::parse('2026-11-21 10:00:00')));

        $this->assertTrue($policy->canRate('Selesai', false));
        $this->assertFalse($policy->canRate('Selesai', true));
        $this->assertFalse($policy->canRate('Diproses', false));
    }
}
