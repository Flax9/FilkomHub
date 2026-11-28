<?php

namespace App\Modules\Advisor\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu pengambilan mata kuliah (salinan baca-saja dari sistem akademik).
 */
class CourseHistory extends Model
{
    protected $table = 'advisor.course_histories';

    protected $fillable = [
        'profile_id', 'course_code', 'course_name', 'credits', 'semester_taken', 'grade', 'grade_point', 'passed',
    ];

    protected function casts(): array
    {
        return ['grade_point' => 'decimal:2', 'passed' => 'boolean'];
    }

    public function profile(): BelongsTo
    {
        return $this->belongsTo(AcademicProfile::class, 'profile_id');
    }
}
