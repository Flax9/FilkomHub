<?php

namespace App\Modules\Advisor\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Curriculum extends Model
{
    protected $table = 'advisor.curricula';

    protected $fillable = ['code', 'prodi', 'name', 'min_credits', 'min_skm', 'max_semesters'];

    public function courses(): HasMany
    {
        return $this->hasMany(Course::class);
    }
}
