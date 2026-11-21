<?php

namespace App\Modules\Notifikasi\Infrastructure\Persistence\Models;

use App\Modules\Notifikasi\Domain\DeliveryStatus;
use Illuminate\Database\Eloquent\Model;

/** notifikasi.deliveries */
class Delivery extends Model
{
    protected $connection = 'notifikasi';

    protected $table = 'deliveries';

    protected $fillable = ['notification_ref', 'recipient_user_id', 'channel', 'status', 'attempts', 'last_error', 'sent_at'];

    protected function casts(): array
    {
        return [
            'status' => DeliveryStatus::class,
            'attempts' => 'integer',
            'sent_at' => 'datetime',
        ];
    }
}
