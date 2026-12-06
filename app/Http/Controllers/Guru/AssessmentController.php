<?php

namespace App\Http\Controllers\Guru;

use App\Enums\AssessmentAchievement;
use App\Http\Controllers\Controller;
use App\Models\AcademicPeriod;
use App\Models\ClassAssignment;
use App\Models\StudentPlacement;
use App\Models\Teacher;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class AssessmentController extends Controller
{
    private const MATERIALS = [
        'tahfidz' => 'Tahfidz',
        'tilawah' => 'Tilawah',
        'hadist' => 'Hadist',
    ];

    public function materials(): View
    {
        $activePeriod = AcademicPeriod::query()->where('is_active', true)->first();

        return view('guru.assessments.materials', compact('activePeriod'));
    }

    public function students(Request $request, string $material): View
    {
        $materialLabel = $this->materialLabel($material);
        $activePeriod = $this->activePeriod();
        $teacher = $this->teacher($request);

        $classes = ClassAssignment::query()
            ->select(['id', 'class_name'])
            ->where('academic_period_id', $activePeriod->id)
            ->whereHas('placements', fn (Builder $placements) => $placements
                ->where('academic_period_id', $activePeriod->id)
                ->whereHas('teachers', fn (Builder $teachers) => $teachers->whereKey($teacher->id)))
            ->orderBy('class_name')
            ->get();

        $requestedClassId = $request->query('class_assignment_id');
        $selectedClassId = $requestedClassId === null || $requestedClassId === ''
            ? $classes->first()?->id
            : $request->integer('class_assignment_id');

        if ($requestedClassId !== null && $requestedClassId !== '' && ! $classes->contains('id', $selectedClassId)) {
            abort(404);
        }

        $search = trim((string) $request->query('search', $request->query('q', '')));
        $placements = collect();

        if ($selectedClassId !== null) {
            $placements = StudentPlacement::query()
                ->with(['student.user', 'classAssignment'])
                ->where('academic_period_id', $activePeriod->id)
                ->where('class_assignment_id', $selectedClassId)
                ->whereHas('teachers', fn (Builder $teachers) => $teachers->whereKey($teacher->id))
                ->when($search !== '', fn (Builder $query) => $query->whereHas('student', fn (Builder $students) => $students
                    ->where('nis', 'like', '%'.$search.'%')
                    ->orWhereHas('user', fn (Builder $users) => $users->where('name', 'like', '%'.$search.'%'))))
                ->get()
                ->sortBy(fn (StudentPlacement $placement) => $placement->student->user->name, SORT_NATURAL | SORT_FLAG_CASE)
                ->values();
        }

        return view('guru.assessments.students', compact(
            'activePeriod',
            'classes',
            'material',
            'materialLabel',
            'placements',
            'search',
            'selectedClassId',
        ));
    }

    public function show(Request $request, string $material, int $studentPlacement): View
    {
        $materialLabel = $this->materialLabel($material);
        $achievementOptions = AssessmentAchievement::formOptions();
        $activePeriod = $this->activePeriod();
        $teacher = $this->teacher($request);

        $placement = StudentPlacement::query()
            ->with(['student.user', 'classAssignment', 'academicPeriod'])
            ->whereKey($studentPlacement)
            ->where('academic_period_id', $activePeriod->id)
            ->whereHas('teachers', fn (Builder $teachers) => $teachers->whereKey($teacher->id))
            ->firstOrFail();

        if ($material === 'tahfidz') {
            $history = $placement->tahfidzProgressRecords()
                ->with(['teacher.user', 'finalAssessment.teacher.user'])
                ->orderByDesc('assessment_date')
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->get();

            $finalAssessments = $placement->tahfidzFinalAssessments()
                ->with(['teacher.user', 'progressRecord'])
                ->orderByDesc('assessment_date')
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->get();
        } elseif ($material === 'hadist') {
            $history = $placement->hadistProgressRecords()
                ->with(['teacher.user'])
                ->orderByDesc('assessment_date')
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->get();

            $finalAssessments = $placement->hadistFinalAssessments()
                ->with(['teacher.user'])
                ->orderByDesc('assessment_date')
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->get();
        } else {
            $history = $placement->tilawahProgressRecords()
                ->with(['teacher.user', 'finalAssessment.teacher.user'])
                ->orderByDesc('assessment_date')
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->get();

            $finalAssessments = $placement->tilawahFinalAssessments()
                ->with(['teacher.user', 'progressRecord'])
                ->orderByDesc('assessment_date')
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->get();
        }

        return view('guru.assessments.show', compact(
            'history',
            'finalAssessments',
            'achievementOptions',
            'material',
            'materialLabel',
            'placement',
        ));
    }

    private function activePeriod(): AcademicPeriod
    {
        return AcademicPeriod::query()->where('is_active', true)->firstOrFail();
    }

    private function materialLabel(string $material): string
    {
        abort_unless(array_key_exists($material, self::MATERIALS), 404);

        return self::MATERIALS[$material];
    }

    private function teacher(Request $request): Teacher
    {
        return $request->user()->teacher()->firstOrFail();
    }
}
