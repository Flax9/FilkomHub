<?php

namespace App\Modules\Portal\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Notification extends Model
{
    public const LEVEL_INFO = 'Info';

    public const LEVEL_PENTING = 'Penting';

    protected $table = 'portal.notifications';

    protected $fillable = [
        'user_id',
        'source_module',
        'title',
        'message',
        'url',
        'level',
        'category',
        'idempotency_key',
        'read_at',
    ];

    protected function casts(): array
    {
        return ['read_at' => 'datetime'];
    }

    /** @return HasMany<NotificationDelivery, $this> */
    public function deliveries(): HasMany
    {
        return $this->hasMany(NotificationDelivery::class, 'notification_id');
    }

    public function isRead(): bool
    {
        return $this->read_at !== null;
    }

    public function isImportant(): bool
    {
        return $this->level === self::LEVEL_PENTING;
    }
}
