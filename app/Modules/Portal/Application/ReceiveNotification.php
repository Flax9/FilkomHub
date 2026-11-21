<?php

namespace App\Modules\Portal\Application;

use App\Modules\Auth\Contracts\IdentityContract;
use App\Modules\Notifikasi\Contracts\DeliveryContract;
use App\Modules\Notifikasi\Contracts\DeliveryRequest;
use App\Modules\Portal\Application\Ports\NotificationInbox;
use App\Modules\Portal\Contracts\NotificationIntakeContract;
use App\Modules\Portal\Contracts\NotificationLevel;
use App\Modules\Portal\Contracts\NotificationMessage;

/**
 * Use case POR-UC-16: menerima event notifikasi (Bagian E §4.3).
 * 1. Simpan di kotak masuk; idempotency_key unik mencegah notifikasi ganda.
 * 2. Antrekan email sesuai preferensi; tingkat Penting selalu ke email.
 */
final class ReceiveNotification implements NotificationIntakeContract
{
    public function __construct(
        private readonly NotificationInbox $inbox,
        private readonly IdentityContract $identity,
        private readonly DeliveryContract $delivery,
    ) {}

    public function submit(NotificationMessage $message): bool
    {
        $id = $this->inbox->storeIfNew($message);

        if ($id === null) {
            return false;
        }

        $recipient = $this->identity->find($message->recipientUserId);
        $sendEmail = $message->level === NotificationLevel::Penting
            || $this->inbox->wantsEmail($message->recipientUserId, $message->source->value);

        if ($recipient !== null && $recipient->aktif && $sendEmail) {
            $this->delivery->queueEmail(new DeliveryRequest(
                notificationRef: $id,
                recipientUserId: $recipient->id,
                recipientEmail: $recipient->email,
                subject: $message->title,
                body: $message->body,
                link: $message->link,
            ));
        }

        return true;
    }
}
