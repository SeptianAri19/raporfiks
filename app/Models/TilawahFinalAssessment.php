<?php

namespace App\Models;

use App\Enums\AssessmentAchievement;
use Illuminate\Database\Eloquent\Model;

class TilawahFinalAssessment extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'assessment_date' => 'date',
            'fluency_final_score' => 'integer',
            'tajwid_final_score' => 'integer',
            'makhraj_final_score' => 'integer',
            'final_fluency_score' => 'integer',
            'final_tajwid_score' => 'integer',
            'final_makhraj_score' => 'integer',
        ];
    }

    public function studentPlacement()
    {
        return $this->belongsTo(StudentPlacement::class);
    }

    public function progressRecord()
    {
        return $this->belongsTo(TilawahProgressRecord::class, 'tilawah_progress_record_id');
    }

    public function teacher()
    {
        return $this->belongsTo(Teacher::class);
    }

    public function getFluencyFinalAchievementArabicAttribute(): string
    {
        return AssessmentAchievement::arabicFor($this->fluency_final_achievement_category);
    }

    public function getTajwidFinalAchievementArabicAttribute(): string
    {
        return AssessmentAchievement::arabicFor($this->tajwid_final_achievement_category);
    }

    public function getMakhrajFinalAchievementArabicAttribute(): string
    {
        return AssessmentAchievement::arabicFor($this->makhraj_final_achievement_category);
    }
}
