<?php

namespace App\Modules\Portal\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventReminder extends Model
{
    protected $table = 'portal.event_reminders';

    protected $fillable = ['event_id', 'user_id', 'reminded_at'];

    protected function casts(): array
    {
        return ['reminded_at' => 'datetime'];
    }

    /** @return BelongsTo<PortalEvent, $this> */
    public function event(): BelongsTo
    {
        return $this->belongsTo(PortalEvent::class, 'event_id');
    }
}
