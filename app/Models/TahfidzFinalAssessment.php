<?php

namespace App\Models;

use App\Enums\AssessmentAchievement;
use Illuminate\Database\Eloquent\Model;

class TahfidzFinalAssessment extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'assessment_date' => 'date',
            'final_score' => 'integer',
        ];
    }

    public function studentPlacement()
    {
        return $this->belongsTo(StudentPlacement::class);
    }

    public function progressRecord()
    {
        return $this->belongsTo(TahfidzProgressRecord::class, 'tahfidz_progress_record_id');
    }

    public function teacher()
    {
        return $this->belongsTo(Teacher::class);
    }

    public function getFinalAchievementArabicAttribute(): string
    {
        return AssessmentAchievement::arabicFor($this->final_achievement_category);
    }
}
