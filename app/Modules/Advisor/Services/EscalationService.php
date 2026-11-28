<?php

namespace App\Modules\Advisor\Services;

use App\Core\Contracts\Events\EscalationTicketRequested;
use App\Core\Contracts\Events\NotificationRequested;

/**
 * Titik keluar Advisor ke Portal. Advisor tidak menulis ke schema portal;
 * ia hanya mengirim event yang didengarkan Portal.
 */
class EscalationService
{
    /** Panggil hanya setelah mahasiswa menekan konfirmasi (ADV-F-07). */
    public function escalateToHelpdesk(int $studentId, string $topic, string $description): void
    {
        EscalationTicketRequested::dispatch($studentId, $topic, $description);

        NotificationRequested::dispatch(
            $studentId,
            'advisor',
            'Eskalasi diteruskan ke helpdesk',
            "Kasus \"{$topic}\" sudah menjadi tiket di Portal.",
            route('portal.dashboard'),
        );
    }
}
