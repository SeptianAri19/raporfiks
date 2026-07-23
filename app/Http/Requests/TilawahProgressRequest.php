<?php

namespace App\Http\Requests;

use App\Enums\AssessmentAchievement;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TilawahProgressRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'assessment_date' => ['required', 'date'],
            'juz' => ['required', 'string', 'max:50'],
            'surah_or_description' => ['required', 'string', 'max:2000'],
            'fluency_achievement_category' => ['required', Rule::in(AssessmentAchievement::values())],
            'tajwid_achievement_category' => ['required', Rule::in(AssessmentAchievement::values())],
            'makhraj_achievement_category' => ['required', Rule::in(AssessmentAchievement::values())],
        ];
    }

    public function attributes(): array
    {
        return [
            'assessment_date' => 'tanggal penilaian',
            'juz' => 'juz',
            'surah_or_description' => 'surah/keterangan',
            'fluency_achievement_category' => 'prestasi harian kelancaran',
            'tajwid_achievement_category' => 'prestasi harian tajwid',
            'makhraj_achievement_category' => 'prestasi harian makhraj',
        ];
    }
}
