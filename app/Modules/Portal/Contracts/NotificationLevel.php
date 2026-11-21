<?php

namespace App\Modules\Portal\Contracts;

/**
 * Tingkat notifikasi. Penting selalu dikirim ke aplikasi dan email serta tidak
 * bisa dimatikan di preferensi (POR-F-16).
 */
enum NotificationLevel: string
{
    case Info = 'Info';
    case Penting = 'Penting';
}
