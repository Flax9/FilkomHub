<?php

namespace App\Modules\Portal\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** portal.notifications: kotak masuk notifikasi terpadu. */
class Notification extends Model
{
    protected $connection = 'portal';

    protected $table = 'notifications';

    protected $fillable = ['recipient_user_id', 'sumber', 'judul', 'isi', 'tingkat', 'tautan', 'idempotency_key', 'read_at'];

    protected function casts(): array
    {
        return ['read_at' => 'datetime'];
    }

    public function scopeFor(Builder $query, int $userId): Builder
    {
        return $query->where('recipient_user_id', $userId);
    }

    public function scopeUnread(Builder $query): Builder
    {
        return $query->whereNull('read_at');
    }
}
