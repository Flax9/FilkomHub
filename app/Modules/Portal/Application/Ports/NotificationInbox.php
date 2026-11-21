<?php

namespace App\Modules\Portal\Application\Ports;

use App\Modules\Portal\Contracts\NotificationMessage;

interface NotificationInbox
{
    /** Simpan bila kunci idempotensi belum ada. @return int|null ID baru, null bila duplikat. */
    public function storeIfNew(NotificationMessage $message): ?int;

    /** Apakah penerima mengaktifkan email untuk kategori (sumber) ini. Default: aktif. */
    public function wantsEmail(int $userId, string $category): bool;
}
