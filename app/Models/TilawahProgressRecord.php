<?php

namespace App\Models;

use App\Enums\AssessmentAchievement;
use Illuminate\Database\Eloquent\Model;

class TilawahProgressRecord extends Model
{
    public const CATEGORY_PROGRESS = 'perkembangan';

    public const CATEGORY_FINAL = 'penilaian_akhir';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'assessment_date' => 'date',
            'fluency_score' => 'integer',
            'tajwid_score' => 'integer',
            'makhraj_score' => 'integer',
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

    public function finalAssessment()
    {
        return $this->hasOne(TilawahFinalAssessment::class);
    }

    public function getFluencyAchievementArabicAttribute(): string
    {
        return AssessmentAchievement::arabicFor($this->fluency_achievement_category);
    }

    public function getTajwidAchievementArabicAttribute(): string
    {
        return AssessmentAchievement::arabicFor($this->tajwid_achievement_category);
    }

    public function getMakhrajAchievementArabicAttribute(): string
    {
        return AssessmentAchievement::arabicFor($this->makhraj_achievement_category);
    }
}
