<?php

namespace App\Modules\Portal\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PortalEvent extends Model
{
    public const STATUS_AKTIF = 'Aktif';

    public const STATUS_DIBATALKAN = 'Dibatalkan';

    public const CATEGORIES = ['Akademik', 'Seminar', 'LO/LSO', 'Libur'];

    protected $table = 'portal.events';

    protected $fillable = [
        'created_by',
        'title',
        'description',
        'category',
        'location',
        'starts_at',
        'ends_at',
        'is_all_day',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_all_day' => 'boolean',
        ];
    }

    /** @return HasMany<EventReminder, $this> */
    public function reminders(): HasMany
    {
        return $this->hasMany(EventReminder::class, 'event_id');
    }
}
