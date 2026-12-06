<?php

namespace App\Http\Requests;

use App\Enums\AssessmentAchievement;
use App\Models\StudentPlacement;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class HadistProgressRequest extends FormRequest
{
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
            'title' => ['nullable', 'string', 'max:100'],
            'description' => ['required', 'string', 'max:2000'],
            'daily_achievement_category' => ['required', Rule::in(AssessmentAchievement::values())],
        ];
    }

    public function attributes(): array
    {
        return [
            'assessment_date' => 'tanggal penilaian',
            'title' => 'judul/kitab',
            'description' => 'hadist/keterangan',
            'daily_achievement_category' => 'prestasi harian',
        ];
    }

    protected function getRedirectUrl(): string
    {
        return route('guru.assessments.students.show', [
            'material' => 'hadist',
            'studentPlacement' => $this->route('studentPlacement'),
            'tab' => 'daily',
        ]);
    }
}
