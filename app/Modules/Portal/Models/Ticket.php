<?php

namespace App\Modules\Portal\Models;

use Illuminate\Database\Eloquent\Model;

class Ticket extends Model
{
    public const STATUS_DIAJUKAN = 'Diajukan';

    protected $table = 'portal.tickets';

    protected $fillable = ['student_id', 'source_module', 'topic', 'description', 'status'];
}
