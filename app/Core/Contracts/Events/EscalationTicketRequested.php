<?php

namespace App\Core\Contracts\Events;

use Illuminate\Foundation\Events\Dispatchable;

/**
 * Eskalasi kasus Advisor menjadi tiket helpdesk Portal (ADV-F-07 -> POR-F-18).
 *
 * Pengirim: Advisor, hanya setelah mahasiswa menekan konfirmasi.
 * Pendengar: Portal, yang membuat tiket di portal.tickets atas nama mahasiswa.
 */
final class EscalationTicketRequested
{
    use Dispatchable;

    public function __construct(
        public readonly int $student_id, // mahasiswa pemilik tiket (core.users.id)
        public readonly string $topic,
        public readonly string $description,
    ) {}
}
