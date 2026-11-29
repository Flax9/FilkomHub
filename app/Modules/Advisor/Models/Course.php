<?php

namespace App\Modules\Advisor\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Katalog mata kuliah per kurikulum, dengan rumpun (cluster) dan prasyarat.
 */
class Course extends Model
{
    public const TYPE_WAJIB = 'wajib';

    public const TYPE_PILIHAN = 'pilihan';

    protected $table = 'advisor.courses';

    protected $fillable = [
        'curriculum_id', 'code', 'name', 'credits', 'recommended_semester', 'type', 'cluster', 'prerequisites',
    ];

    protected function casts(): array
    {
        return ['prerequisites' => 'array'];
    }

    public function curriculum(): BelongsTo
    {
        return $this->belongsTo(Curriculum::class);
    }
}
