<?php

namespace App\Modules\Notifikasi\Infrastructure;

use App\Modules\Notifikasi\Contracts\DeliveryContract;
use App\Modules\Notifikasi\Contracts\DeliveryRequest;
use App\Modules\Notifikasi\Domain\DeliveryStatus;
use App\Modules\Notifikasi\Infrastructure\Jobs\SendEmailDelivery;
use App\Modules\Notifikasi\Infrastructure\Persistence\Models\Delivery;

final class EmailDeliveryService implements DeliveryContract
{
    public function queueEmail(DeliveryRequest $request): int
    {
        $delivery = Delivery::query()->create([
            'notification_ref' => $request->notificationRef,
            'recipient_user_id' => $request->recipientUserId,
            'channel' => 'email',
            'status' => DeliveryStatus::Antre,
            'attempts' => 0,
        ]);

        // after_commit: job baru masuk antrean setelah transaksi pemanggil selesai.
        SendEmailDelivery::dispatch($delivery->id, $request)
            ->onQueue(config('filkomhub.notifications.queue'));

        return $delivery->id;
    }
}
