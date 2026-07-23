<?php

namespace App\Http\Requests;

use App\Enums\AssessmentAchievement;
use App\Models\StudentPlacement;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TilawahFinalAssessmentRequest extends FormRequest
{
    protected $errorBag = 'tilawahFinal';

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
            'fluency_final_achievement_category' => ['required', Rule::in(AssessmentAchievement::values())],
            'tajwid_final_achievement_category' => ['required', Rule::in(AssessmentAchievement::values())],
            'makhraj_final_achievement_category' => ['required', Rule::in(AssessmentAchievement::values())],
        ];

        if ($this->isMethod('post')) {
            $rules['tilawah_progress_record_id'] = [
                'required',
                'integer',
                Rule::unique('tilawah_final_assessments', 'tilawah_progress_record_id'),
            ];
        }

        return $rules;
    }

    public function attributes(): array
    {
        return [
            'tilawah_progress_record_id' => 'data perkembangan Tilawah',
            'fluency_final_achievement_category' => 'prestasi akhir kelancaran',
            'tajwid_final_achievement_category' => 'prestasi akhir tajwid',
            'makhraj_final_achievement_category' => 'prestasi akhir makhraj',
        ];
    }

    protected function getRedirectUrl(): string
    {
        return route('guru.assessments.students.show', [
            'material' => 'tilawah',
            'studentPlacement' => $this->route('studentPlacement'),
            'tab' => 'final',
        ]);
    }
}
