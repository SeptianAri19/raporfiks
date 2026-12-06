<?php

namespace App\Models;

use App\Enums\AssessmentAchievement;
use Illuminate\Database\Eloquent\Model;

class HadistFinalAssessment extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'assessment_date' => 'date',
        ];
    }

    public function studentPlacement()
    {
        return $this->belongsTo(StudentPlacement::class);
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
