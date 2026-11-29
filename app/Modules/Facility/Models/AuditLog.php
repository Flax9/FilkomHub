<?php

namespace App\Modules\Facility\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Jejak audit modul Facility (FAC-NF-08): pelaku, waktu, aksi, objek, nilai lama dan baru.
 *
 * @property int|null $actor_user_id
 * @property string $action
 * @property string $object_type
 * @property string|null $object_id
 */
class AuditLog extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'facility.audit_logs';

    protected $fillable = ['actor_user_id', 'action', 'object_type', 'object_id', 'old_values', 'new_values'];

    protected function casts(): array
    {
        return ['old_values' => 'array', 'new_values' => 'array'];
    }
}
