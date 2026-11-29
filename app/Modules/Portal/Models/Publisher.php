<?php

namespace App\Modules\Portal\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Publisher extends Model
{
    public const TYPE_HUMAS = 'humas';

    public const TYPE_KAPRODI = 'kaprodi';

    public const TYPE_UNIT = 'unit';

    public const TYPE_LOLSO = 'lolso';

    public const SCOPE_ALL = 'all';

    public const SCOPE_PRODI = 'prodi';

    public const SCOPE_DEPARTMENT = 'department';

    protected $table = 'portal.publishers';

    protected $fillable = [
        'user_id',
        'publisher_type',
        'organization_name',
        'scope_type',
        'scope_value',
        'is_active',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    /** @return HasMany<Announcement, $this> */
    public function announcements(): HasMany
    {
        return $this->hasMany(Announcement::class, 'publisher_id');
    }

    public function displayName(string $fallbackUserName = 'Penerbit FILKOM'): string
    {
        if ($this->publisher_type === self::TYPE_LOLSO && $this->organization_name) {
            return $this->organization_name;
        }

        if ($this->publisher_type === self::TYPE_KAPRODI && $this->scope_value) {
            return 'Kaprodi '.$this->scope_value;
        }

        if ($this->publisher_type === self::TYPE_HUMAS) {
            return $this->organization_name ?: 'Tim Humas FILKOM';
        }

        return $this->organization_name ?: $fallbackUserName;
    }
}
