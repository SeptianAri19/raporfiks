<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Teacher extends Model
{
    protected $guarded = ['id'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function placements()
    {
        return $this->belongsToMany(StudentPlacement::class, 'placement_teacher')
            ->withTimestamps();
    }

    public function tahfidzProgressRecords()
    {
        return $this->hasMany(TahfidzProgressRecord::class)
            ->where('category', TahfidzProgressRecord::CATEGORY_PROGRESS);
    }

    public function tilawahProgressRecords()
    {
        return $this->hasMany(TilawahProgressRecord::class)
            ->where('category', TilawahProgressRecord::CATEGORY_PROGRESS);
    }

    public function tahfidzFinalAssessmentRecords()
    {
        return $this->hasMany(TahfidzProgressRecord::class)
            ->where('category', TahfidzProgressRecord::CATEGORY_FINAL);
    }

    public function tilawahFinalAssessmentRecords()
    {
        return $this->hasMany(TilawahProgressRecord::class)
            ->where('category', TilawahProgressRecord::CATEGORY_FINAL);
    }

    public function tahfidzFinalAssessments()
    {
        return $this->hasMany(TahfidzFinalAssessment::class);
    }

    public function tilawahFinalAssessments()
    {
        return $this->hasMany(TilawahFinalAssessment::class);
    }

    public function hadistProgressRecords()
    {
        return $this->hasMany(HadistProgressRecord::class);
    }

    public function hadistFinalAssessments()
    {
        return $this->hasMany(HadistFinalAssessment::class);
    }
}
