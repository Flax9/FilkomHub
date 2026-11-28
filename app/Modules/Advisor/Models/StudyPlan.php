<?php

namespace App\Modules\Advisor\Models;

use Illuminate\Database\Eloquent\Model;

class StudyPlan extends Model
{
    protected $table = 'advisor.study_plans';

    protected $fillable = ['student_id', 'semester', 'status'];
}
