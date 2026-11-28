<?php

namespace App\Modules\Advisor\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Audit trail Advisor, hanya-tambah (ADV-F-09, ADV-NF-06).
 */
class AuditLog extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'advisor.audit_logs';

    protected $fillable = ['actor_id', 'action', 'object_type', 'object_id', 'old_values', 'new_values'];

    protected function casts(): array
    {
        return ['old_values' => 'array', 'new_values' => 'array'];
    }

    public static function record(?int $actorId, string $action, string $objectType, ?int $objectId, ?array $old = null, ?array $new = null): self
    {
        return self::query()->create([
            'actor_id' => $actorId,
            'action' => $action,
            'object_type' => $objectType,
            'object_id' => $objectId,
            'old_values' => $old,
            'new_values' => $new,
        ]);
    }
}
