<?php

namespace App\Modules\Portal\Jobs;

use App\Core\Models\User;
use App\Modules\Portal\Mail\PortalNotificationMail;
use App\Modules\Portal\Models\NotificationDelivery;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Mengirim notifikasi email melalui SMTP dengan pencatatan status dan pengulangan
 * maksimal 3 kali bila gagal (POR-F-17, POR-NF-05).
 */
class DeliverNotificationEmailJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [10, 30, 60];

    public function __construct(public readonly int $deliveryId) {}

    public function handle(): void
    {
        $delivery = NotificationDelivery::query()->with('notification')->find($this->deliveryId);

        if ($delivery === null || $delivery->notification === null) {
            return;
        }

        if ($delivery->status === NotificationDelivery::STATUS_TERKIRIM) {
            return;
        }

        $user = User::query()->find($delivery->user_id);
        if ($user === null || ! $user->email) {
            $delivery->update([
                'attempts' => $delivery->attempts + 1,
                'status' => NotificationDelivery::STATUS_GAGAL,
                'last_error' => 'Email pengguna tidak tersedia.',
            ]);

            return;
        }

        $attempt = $delivery->attempts + 1;
        $delivery->update(['attempts' => $attempt]);

        try {
            Mail::to($user->email)->send(new PortalNotificationMail($delivery->notification));

            $delivery->update([
                'status' => NotificationDelivery::STATUS_TERKIRIM,
                'last_error' => null,
                'sent_at' => now(),
            ]);
        } catch (Throwable $exception) {
            $delivery->update([
                'status' => $attempt >= $this->tries
                    ? NotificationDelivery::STATUS_GAGAL
                    : NotificationDelivery::STATUS_ANTRE,
                'last_error' => $exception->getMessage(),
            ]);

            throw $exception;
        }
    }

    public function failed(Throwable $exception): void
    {
        NotificationDelivery::query()
            ->where('id', $this->deliveryId)
            ->update([
                'status' => NotificationDelivery::STATUS_GAGAL,
                'last_error' => $exception->getMessage(),
            ]);
    }
}
