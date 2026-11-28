<?php

namespace App\Modules\Portal\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Announcement extends Model
{
    public const STATUS_DRAF = 'Draf';

    public const STATUS_MENUNGGU = 'Menunggu Persetujuan';

    public const STATUS_TERJADWAL = 'Terjadwal';

    public const STATUS_TERBIT = 'Terbit';

    public const STATUS_DITOLAK = 'Ditolak';

    public const STATUS_KEDALUWARSA = 'Kedaluwarsa';

    public const CATEGORIES = [
        'Akademik',
        'Keuangan',
        'Umum',
        'Kegiatan LO/LSO',
    ];

    protected $table = 'portal.announcements';

    protected $fillable = [
        'publisher_id',
        'title',
        'body',
        'category',
        'is_mandatory',
        'status',
        'rejection_reason',
        'approved_by',
        'approved_at',
        'attachment_path',
        'attachment_name',
        'attachment_mime',
        'attachment_size',
        'estimated_recipients',
        'published_at',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'is_mandatory' => 'boolean',
            'approved_at' => 'datetime',
            'published_at' => 'datetime',
            'expires_at' => 'date',
            'attachment_size' => 'integer',
            'estimated_recipients' => 'integer',
        ];
    }

    /** @return BelongsTo<Publisher, $this> */
    public function publisher(): BelongsTo
    {
        return $this->belongsTo(Publisher::class, 'publisher_id');
    }

    /** @return HasMany<AnnouncementAudience, $this> */
    public function audiences(): HasMany
    {
        return $this->hasMany(AnnouncementAudience::class, 'announcement_id');
    }

    /** @return HasMany<AnnouncementRead, $this> */
    public function reads(): HasMany
    {
        return $this->hasMany(AnnouncementRead::class, 'announcement_id');
    }
}
