<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Student extends Model
{
    protected $guarded = ['id'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function tahfidzScores()
    {
        return $this->hasMany(TahfidzScore::class);
    }

    public function tilawahScores()
    {
        return $this->hasMany(TilawahScore::class);
    }

    public function placements()
    {
        return $this->hasMany(StudentPlacement::class);
    }
}
