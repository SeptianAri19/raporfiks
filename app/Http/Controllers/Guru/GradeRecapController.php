<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\AcademicPeriod;
use App\Models\ClassAssignment;
use App\Models\StudentPlacement;
use App\Models\Teacher;
use App\Support\AssessmentCompletion;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class GradeRecapController extends Controller
{
    public function index(Request $request): View
    {
        $teacher = $request->user()->teacher()->firstOrFail();
        $periods = $this->periods($teacher);
        $years = $periods->pluck('academic_year')->unique()->values();
        $defaultPeriod = $periods->firstWhere('is_active', true) ?? $periods->first();

        $requestedYear = trim((string) $request->query('academic_year'));
        $selectedYear = $years->contains($requestedYear)
            ? $requestedYear
            : $defaultPeriod?->academic_year;

        $semesters = $periods
            ->where('academic_year', $selectedYear)
            ->pluck('semester')
            ->unique()
            ->values();
        $requestedSemester = trim((string) $request->query('semester'));
        $defaultSemester = $defaultPeriod?->academic_year === $selectedYear
            ? $defaultPeriod->semester
            : $semesters->first();
        $selectedSemester = $semesters->contains($requestedSemester)
            ? $requestedSemester
            : $defaultSemester;
        $selectedPeriod = $periods->first(fn (AcademicPeriod $period): bool => $period->academic_year === $selectedYear
            && $period->semester === $selectedSemester
        );

        $classes = $this->classes($teacher, $selectedPeriod);
        $requestedClassId = $request->integer('class_assignment_id');
        $selectedClassId = $classes->contains('id', $requestedClassId)
            ? $requestedClassId
            : $classes->first()?->id;
        $placements = collect();

        if ($selectedClassId !== null) {
            $placements = StudentPlacement::query()
                ->with([
                    'student.user:id,name',
                    'academicPeriod:id,academic_year,semester,is_active',
                    'classAssignment:id,class_name',
                ])
                ->withCount([
                    'tahfidzProgressRecords as tahfidz_progress_count',
                    'tahfidzProgressRecords as tahfidz_daily_count' => fn (Builder $records) => AssessmentCompletion::tahfidzDailyFilled($records),
                    'tahfidzProgressRecords as tahfidz_final_count' => fn (Builder $records) => $records
                        ->tap(fn (Builder $query) => AssessmentCompletion::tahfidzCompleted($query)),
                    'tilawahProgressRecords as tilawah_progress_count',
                    'tilawahProgressRecords as tilawah_daily_count' => fn (Builder $records) => AssessmentCompletion::tilawahDailyFilled($records),
                    'tilawahProgressRecords as tilawah_final_count' => fn (Builder $records) => $records
                        ->tap(fn (Builder $query) => AssessmentCompletion::tilawahCompleted($query)),
                ])
                ->where('class_assignment_id', $selectedClassId)
                ->whereHas('teachers', fn (Builder $teachers) => $teachers->whereKey($teacher->id))
                ->get()
                ->each(function (StudentPlacement $placement): void {
                    $totalDaily = $placement->tahfidz_daily_count
                        + $placement->tilawah_daily_count;
                    $tahfidzComplete = $placement->tahfidz_progress_count > 0
                        && $placement->tahfidz_daily_count === $placement->tahfidz_progress_count
                        && $placement->tahfidz_final_count === $placement->tahfidz_progress_count;
                    $tilawahComplete = $placement->tilawah_progress_count > 0
                        && $placement->tilawah_daily_count === $placement->tilawah_progress_count
                        && $placement->tilawah_final_count === $placement->tilawah_progress_count;

                    $status = match (true) {
                        $totalDaily === 0 => 'belum_mulai',
                        $tahfidzComplete && $tilawahComplete => 'selesai',
                        default => 'proses',
                    };

                    $placement->setAttribute('recap_status', $status);
                    $placement->setAttribute('input_material', match (true) {
                        ! $tahfidzComplete => 'tahfidz',
                        ! $tilawahComplete => 'tilawah',
                        default => 'tahfidz',
                    });
                })
                ->sortBy(fn (StudentPlacement $placement): string => $placement->student->user->name,
                    SORT_NATURAL | SORT_FLAG_CASE)
                ->values();
        }

        return view('guru.grade-recaps.index', compact(
            'classes',
            'placements',
            'selectedClassId',
            'selectedPeriod',
            'selectedSemester',
            'selectedYear',
            'semesters',
            'years',
        ));
    }

    private function periods(Teacher $teacher): Collection
    {
        return AcademicPeriod::query()
            ->select(['id', 'academic_year', 'semester', 'is_active'])
            ->whereHas('placements', fn (Builder $placements) => $placements
                ->whereHas('teachers', fn (Builder $teachers) => $teachers->whereKey($teacher->id)))
            ->orderByDesc('academic_year')
            ->orderBy('semester')
            ->get();
    }

    private function classes(Teacher $teacher, ?AcademicPeriod $period): Collection
    {
        if ($period === null) {
            return collect();
        }

        return ClassAssignment::query()
            ->select(['id', 'class_name'])
            ->where('academic_period_id', $period->id)
            ->whereHas('placements', fn (Builder $placements) => $placements
                ->whereHas('teachers', fn (Builder $teachers) => $teachers->whereKey($teacher->id)))
            ->orderBy('class_name')
            ->get();
    }
}
