<?php

namespace App\Http\Requests;

use App\Enums\AssessmentAchievement;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TahfidzProgressRequest extends FormRequest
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
            'daily_achievement_category' => ['required', Rule::in(AssessmentAchievement::values())],
        ];
    }

    public function attributes(): array
    {
        return [
            'assessment_date' => 'tanggal penilaian',
            'juz' => 'juz',
            'surah_or_description' => 'surah/keterangan',
            'daily_achievement_category' => 'prestasi harian',
        ];
    }
}
