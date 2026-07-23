<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TajwidScore extends Model
{
    protected $guarded = ['id'];

    public function student()
    {
        return $this->belongsTo(Student::class);
    }
}
