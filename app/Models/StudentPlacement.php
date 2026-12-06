<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StudentPlacement extends Model
{
    protected $guarded = ['id'];

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function academicPeriod()
    {
        return $this->belongsTo(AcademicPeriod::class);
    }

    public function classAssignment()
    {
        return $this->belongsTo(ClassAssignment::class);
    }

    public function teachers()
    {
        return $this->belongsToMany(Teacher::class, 'placement_teacher')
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

    public function legacyTahfidzFinalAssessmentRecords()
    {
        return $this->hasMany(TahfidzProgressRecord::class)
            ->where('category', TahfidzProgressRecord::CATEGORY_FINAL);
    }

    public function legacyTilawahFinalAssessmentRecords()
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

    public function reportVerifications()
    {
        return $this->hasMany(ReportVerification::class);
    }
}
