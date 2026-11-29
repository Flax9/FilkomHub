<?php

namespace App\Modules\Facility\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Riwayat status booking (ERD 7.4). actor_user_id null = sistem (penjadwal).
 *
 * @property int $id
 * @property int $booking_id
 * @property string $status
 * @property int|null $actor_user_id
 * @property string|null $reason
 */
class BookingStatusHistory extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'facility.booking_status_histories';

    protected $fillable = ['booking_id', 'status', 'actor_user_id', 'reason'];
}
