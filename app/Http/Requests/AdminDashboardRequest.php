<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdminDashboardRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'admin';
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'academic_year' => ['nullable', 'string', 'max:20', Rule::exists('academic_periods', 'academic_year')],
            'semester' => ['nullable', Rule::in(['Ganjil', 'Genap'])],
            'class_assignment_id' => ['nullable', 'integer', Rule::exists('class_assignments', 'id')],
            'status' => ['nullable', Rule::in(['all', 'belum_mulai', 'proses', 'selesai'])],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }
}
