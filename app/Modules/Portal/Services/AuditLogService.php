<?php

namespace App\Modules\Portal\Services;

use App\Modules\Portal\Models\AuditLog;

/**
 * Pencatatan audit trail modul Portal (POR-NF-09, PLT-NF-06).
 */
class AuditLogService
{
    /**
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>|null  $newValues
     */
    public function record(
        ?int $actorId,
        string $action,
        string $objectType,
        int|string $objectId,
        ?array $oldValues = null,
        ?array $newValues = null,
    ): AuditLog {
        return AuditLog::query()->create([
            'actor_id' => $actorId,
            'action' => $action,
            'object_type' => $objectType,
            'object_id' => (string) $objectId,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'created_at' => now(),
        ]);
    }
}
