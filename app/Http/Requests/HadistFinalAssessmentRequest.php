<?php

namespace App\Http\Requests;

use App\Enums\AssessmentAchievement;
use App\Models\StudentPlacement;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class HadistFinalAssessmentRequest extends FormRequest
{
    protected $errorBag = 'hadistFinal';

    public function authorize(): bool
    {
        $teacher = $this->user()?->teacher;

        return $teacher !== null
            && StudentPlacement::query()
                ->whereKey($this->route('studentPlacement'))
                ->whereHas('teachers', fn ($teachers) => $teachers->whereKey($teacher->id))
                ->exists();
    }

    public function rules(): array
    {
        return [
            'assessment_date' => ['required', 'date'],
            'hadist_name' => ['required', 'string', 'max:255'],
            'final_achievement_category' => ['required', Rule::in(AssessmentAchievement::values())],
        ];
    }

    public function attributes(): array
    {
        return [
            'assessment_date' => 'tanggal penilaian',
            'hadist_name' => 'nama hadist',
            'final_achievement_category' => 'nilai akhir',
        ];
    }

    protected function getRedirectUrl(): string
    {
        return route('guru.assessments.students.show', [
            'material' => 'hadist',
            'studentPlacement' => $this->route('studentPlacement'),
            'tab' => 'final',
        ]);
    }
}
