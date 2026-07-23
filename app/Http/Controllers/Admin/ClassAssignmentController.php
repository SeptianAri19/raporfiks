<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ClassAssignment;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ClassAssignmentController extends Controller
{
    public function store(Request $request)
    {
        ClassAssignment::create($this->validated($request));

        return back()->with('success', 'Kelas dan wali kelas berhasil ditambahkan.');
    }

    public function update(Request $request, ClassAssignment $classAssignment)
    {
        $classAssignment->update($this->validated($request, $classAssignment));

        return back()->with('success', 'Kelas dan wali kelas berhasil diperbarui.');
    }

    public function destroy(ClassAssignment $classAssignment)
    {
        if ($classAssignment->placements()->exists()) {
            return back()->withErrors(['class' => 'Kelas masih memiliki penempatan siswa dan tidak dapat dihapus.']);
        }
        $classAssignment->delete();

        return back()->with('success', 'Kelas berhasil dihapus.');
    }

    private function validated(Request $request, ?ClassAssignment $assignment = null): array
    {
        return $request->validate([
            'academic_period_id' => ['required', 'exists:academic_periods,id'],
            'class_name' => ['required', 'string', 'max:100', Rule::unique('class_assignments')->where(fn ($query) => $query->where('academic_period_id', $request->academic_period_id))->ignore($assignment?->id)],
            'homeroom_teacher_id' => ['required', Rule::exists('users', 'id')->where('role', 'guru')],
        ]);
    }
}
