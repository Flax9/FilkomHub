<?php

namespace App\Modules\Advisor\Models;

use Illuminate\Database\Eloquent\Model;

class StudyPlanItem extends Model
{
    protected $table = 'advisor.study_plan_items';

    protected $fillable = ['study_plan_id', 'course_code'];
}
