<?php

namespace Tests\Core;

use App\Core\Contracts\Events\EscalationTicketRequested;
use App\Core\Contracts\Events\NotificationRequested;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\TestCase;

/**
 * Field baru pada event kontrak bersifat opsional, sehingga pemanggil lama tetap berjalan.
 */
class ContractCompatibilityTest extends TestCase
{
    public function test_notifikasi_lama_tetap_valid_dengan_level_info(): void
    {
        $event = new NotificationRequested(1, 'facility', 'Judul', 'Isi', '/facility');

        $this->assertSame(NotificationRequested::LEVEL_INFO, $event->level);
        $this->assertNull($event->idempotency_key);
    }

    public function test_notifikasi_penting_dengan_kunci_idempotensi(): void
    {
        $event = new NotificationRequested(
            1, 'advisor', 'Early warning', 'IPK semester < 2,00', null,
            level: NotificationRequested::LEVEL_PENTING,
            idempotency_key: 'advisor:early-warning:1:2026-ganjil',
        );

        $this->assertContains($event->level, NotificationRequested::LEVELS);
        $this->assertSame('advisor:early-warning:1:2026-ganjil', $event->idempotency_key);
    }

    public function test_eskalasi_lama_tetap_valid_dan_field_baru_opsional(): void
    {
        $lama = new EscalationTicketRequested(1, 'Cuti akademik', 'Mohon arahan.');
        $this->assertNull($lama->category);
        $this->assertNull($lama->case_id);
        $this->assertNull($lama->consented_at);

        $baru = new EscalationTicketRequested(1, 'Cuti akademik', 'Mohon arahan.', 'Layanan Akademik', 7, CarbonImmutable::now());
        $this->assertSame(7, $baru->case_id);
        $this->assertNotNull($baru->consented_at);
    }
}
