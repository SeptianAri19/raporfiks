<?php

namespace App\Http\Requests;

use App\Enums\AssessmentAchievement;
use App\Models\StudentPlacement;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TahfidzFinalAssessmentRequest extends FormRequest
{
    protected $errorBag = 'tahfidzFinal';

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
        $rules = [
            'final_achievement_category' => ['required', Rule::in(AssessmentAchievement::values())],
        ];

        if ($this->isMethod('post')) {
            $rules['tahfidz_progress_record_id'] = [
                'required',
                'integer',
                Rule::unique('tahfidz_final_assessments', 'tahfidz_progress_record_id'),
            ];
        }

        return $rules;
    }

    public function attributes(): array
    {
        return [
            'tahfidz_progress_record_id' => 'data perkembangan Tahfidz',
            'final_achievement_category' => 'prestasi akhir',
        ];
    }

    protected function getRedirectUrl(): string
    {
        return route('guru.assessments.students.show', [
            'material' => 'tahfidz',
            'studentPlacement' => $this->route('studentPlacement'),
            'tab' => 'final',
        ]);
    }
}
