<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\ClassAssignment;
use App\Models\StudentPlacement;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $teacher = $request->user()->teacher()->first();
        $search = trim($request->string('search')->toString());
        $classAssignmentId = $request->integer('class_assignment_id') ?: null;

        $placements = StudentPlacement::query()
            ->select('student_placements.*')
            ->join('academic_periods', 'academic_periods.id', '=', 'student_placements.academic_period_id')
            ->join('class_assignments', 'class_assignments.id', '=', 'student_placements.class_assignment_id')
            ->join('students', 'students.id', '=', 'student_placements.student_id')
            ->join('users', 'users.id', '=', 'students.user_id')
            ->where('academic_periods.is_active', true)
            ->with([
                'student.user:id,name',
                'academicPeriod:id,academic_year,semester',
                'classAssignment:id,class_name',
            ])
            ->when(
                $teacher !== null,
                fn (Builder $query) => $query->whereHas(
                    'teachers',
                    fn (Builder $teachers) => $teachers->whereKey($teacher->id),
                ),
                fn (Builder $query) => $query->whereRaw('1 = 0'),
            )
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('students.nis', 'like', "%{$search}%")
                        ->orWhere('users.name', 'like', "%{$search}%");
                });
            })
            ->when(
                $classAssignmentId !== null,
                fn (Builder $query) => $query->where('student_placements.class_assignment_id', $classAssignmentId),
            )
            ->orderByDesc('academic_periods.academic_year')
            ->orderByRaw("CASE academic_periods.semester WHEN 'Genap' THEN 2 WHEN 'Ganjil' THEN 1 ELSE 0 END DESC")
            ->orderBy('class_assignments.class_name')
            ->orderBy('users.name')
            ->paginate(15)
            ->withQueryString();

        $classes = ClassAssignment::query()
            ->with('academicPeriod:id,academic_year,semester')
            ->whereHas('academicPeriod', fn (Builder $periods) => $periods->where('is_active', true))
            ->when(
                $teacher !== null,
                fn (Builder $query) => $query->whereHas(
                    'placements.teachers',
                    fn (Builder $teachers) => $teachers->whereKey($teacher->id),
                ),
                fn (Builder $query) => $query->whereRaw('1 = 0'),
            )
            ->orderByDesc('academic_period_id')
            ->orderBy('class_name')
            ->get(['id', 'academic_period_id', 'class_name']);

        return view('guru.dashboard', compact(
            'classAssignmentId',
            'classes',
            'placements',
            'search',
        ));
    }
}
