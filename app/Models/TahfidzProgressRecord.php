<?php

namespace App\Models;

use App\Enums\AssessmentAchievement;
use Illuminate\Database\Eloquent\Model;

class TahfidzProgressRecord extends Model
{
    public const CATEGORY_PROGRESS = 'perkembangan';

    public const CATEGORY_FINAL = 'penilaian_akhir';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'assessment_date' => 'date',
            'daily_score' => 'integer',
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
        return $this->hasOne(TahfidzFinalAssessment::class);
    }

    public function getDailyAchievementArabicAttribute(): string
    {
        return AssessmentAchievement::arabicFor($this->daily_achievement_category);
    }
}
