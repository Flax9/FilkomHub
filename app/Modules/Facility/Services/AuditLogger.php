<?php

namespace App\Modules\Facility\Services;

use App\Modules\Facility\Models\AuditLog;

/**
 * Mencatat aksi penting Facility ke facility.audit_logs (FAC-NF-08): pembuatan, perubahan,
 * persetujuan, pembatalan, verifikasi, dan akses ditolak.
 */
class AuditLogger
{
    /**
     * @param  array<string, mixed>|null  $old
     * @param  array<string, mixed>|null  $new
     */
    public function log(?int $actorId, string $action, string $objectType, int|string|null $objectId, ?array $old = null, ?array $new = null): void
    {
        AuditLog::query()->create([
            'actor_user_id' => $actorId,
            'action' => $action,
            'object_type' => $objectType,
            'object_id' => $objectId === null ? null : (string) $objectId,
            'old_values' => $old,
            'new_values' => $new,
        ]);
    }
}
