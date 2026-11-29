<?php

namespace App\Modules\Advisor\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Rencana studi mahasiswa untuk satu semester (ADV-F-04).
 * Status: Draf -> Diajukan -> Disetujui | Perlu revisi (-> Draf saat diubah lagi).
 */
class StudyPlan extends Model
{
    public const STATUS_DRAF = 'Draf';

    public const STATUS_DIAJUKAN = 'Diajukan';

    public const STATUS_DISETUJUI = 'Disetujui';

    public const STATUS_PERLU_REVISI = 'Perlu revisi';

    protected $table = 'advisor.study_plans';

    protected $fillable = [
        'student_id', 'semester', 'target_semester', 'status',
        'draft_saved_at', 'submitted_at', 'reviewed_by', 'reviewed_at', 'lecturer_note',
    ];

    protected function casts(): array
    {
        return [
            'draft_saved_at' => 'datetime',
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(StudyPlanItem::class);
    }

    /** Mahasiswa hanya boleh mengubah rencana yang belum diajukan atau yang diminta revisi. */
    public function isEditable(): bool
    {
        return in_array($this->status, [self::STATUS_DRAF, self::STATUS_PERLU_REVISI], true);
    }

    /** @return list<string> */
    public function courseCodes(): array
    {
        return $this->items->pluck('course_code')->values()->all();
    }
}
