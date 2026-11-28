<?php

namespace App\Core\Contracts;

/**
 * Kotak masuk notifikasi milik modul Portal, dibaca oleh layout bersama (lonceng di header).
 *
 * Implementasi: App\Modules\Portal\Services\NotificationService.
 * Modul lain MENGIRIM notifikasi lewat event NotificationRequested, bukan lewat interface ini.
 */
interface NotificationInbox
{
    public function unreadCount(int $userId): int;
}
