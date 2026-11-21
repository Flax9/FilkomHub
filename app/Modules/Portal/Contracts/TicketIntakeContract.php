<?php

namespace App\Modules\Portal\Contracts;

/**
 * Pembuatan tiket helpdesk dari modul lain (Bagian E §4.4).
 * Implementasi dikerjakan bersama fitur helpdesk POR (UC-06); belum di-bind di fondasi.
 */
interface TicketIntakeContract
{
    /** @return string nomor tiket unik, disimpan Advisor di escalations.portal_ticket_ref */
    public function createEscalationTicket(EscalationTicketRequest $request): string;
}
