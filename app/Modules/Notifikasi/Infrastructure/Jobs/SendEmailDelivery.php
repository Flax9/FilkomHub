<?php

namespace App\Modules\Notifikasi\Infrastructure\Jobs;

use App\Modules\Notifikasi\Contracts\DeliveryRequest;
use App\Modules\Notifikasi\Domain\DeliveryStatus;
use App\Modules\Notifikasi\Infrastructure\Mail\NotificationMail;
use App\Modules\Notifikasi\Infrastructure\Persistence\Models\Delivery;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Mail;
use Throwable;

/** Kirim satu email notifikasi; diulang hingga 3 kali (PLT-NF-10). */
final class SendEmailDelivery implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 3;

    /** @var list<int> jeda antarpercobaan (detik) */
    public array $backoff = [10, 60];

    public function __construct(
        public readonly int $deliveryId,
        public readonly DeliveryRequest $request,
    ) {}

    public function handle(): void
    {
        $delivery = Delivery::query()->findOrFail($this->deliveryId);
        $delivery->increment('attempts');

        Mail::to($this->request->recipientEmail)->send(new NotificationMail($this->request));

        $delivery->update(['status' => DeliveryStatus::Terkirim, 'sent_at' => now(), 'last_error' => null]);
    }

    public function failed(Throwable $e): void
    {
        Delivery::query()->whereKey($this->deliveryId)->update([
            'status' => DeliveryStatus::Gagal,
            'last_error' => mb_substr($e->getMessage(), 0, 1000),
        ]);
    }
}
