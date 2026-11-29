<?php

namespace App\Modules\Facility\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Riwayat status laporan kerusakan (ERD 7.4).
 *
 * @property int $damage_report_id
 * @property string $status
 * @property int $actor_user_id
 * @property string|null $note
 */
class DamageReportHistory extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'facility.damage_report_histories';

    protected $fillable = ['damage_report_id', 'status', 'actor_user_id', 'note'];
}
