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

class CompletionStatusController extends Controller
{
    private const STATUS_NOT_STARTED = 'belum_mulai';

    private const STATUS_IN_PROGRESS = 'proses';

    private const STATUS_COMPLETE = 'selesai';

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

        $selectedStatus = in_array($request->query('status'), [
            self::STATUS_NOT_STARTED,
            self::STATUS_IN_PROGRESS,
            self::STATUS_COMPLETE,
        ], true) ? $request->query('status') : 'all';
        $search = trim((string) $request->query('search'));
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
                    'tahfidzProgressRecords as tahfidz_completed_count' => fn (Builder $records) => $records
                        ->tap(fn (Builder $query) => AssessmentCompletion::tahfidzCompleted($query)),
                    'tilawahProgressRecords as tilawah_progress_count',
                    'tilawahProgressRecords as tilawah_daily_count' => fn (Builder $records) => AssessmentCompletion::tilawahDailyFilled($records),
                    'tilawahProgressRecords as tilawah_completed_count' => fn (Builder $records) => $records
                        ->tap(fn (Builder $query) => AssessmentCompletion::tilawahCompleted($query)),
                ])
                ->where('class_assignment_id', $selectedClassId)
                ->whereHas('teachers', fn (Builder $teachers) => $teachers->whereKey($teacher->id))
                ->when($search !== '', fn (Builder $query) => $query
                    ->whereHas('student', fn (Builder $students) => $students
                        ->where('nis', 'like', '%'.$search.'%')
                        ->orWhereHas('user', fn (Builder $users) => $users
                            ->where('name', 'like', '%'.$search.'%'))))
                ->get()
                ->each(function (StudentPlacement $placement): void {
                    $tahfidzStatus = $this->materialStatus(
                        $placement->tahfidz_progress_count,
                        $placement->tahfidz_daily_count,
                        $placement->tahfidz_completed_count,
                    );
                    $tilawahStatus = $this->materialStatus(
                        $placement->tilawah_progress_count,
                        $placement->tilawah_daily_count,
                        $placement->tilawah_completed_count,
                    );

                    $placement->setAttribute('tahfidz_status', $tahfidzStatus);
                    $placement->setAttribute('tilawah_status', $tilawahStatus);
                    $placement->setAttribute(
                        'overall_status',
                        $this->overallStatus($tahfidzStatus, $tilawahStatus),
                    );
                })
                ->when(
                    $selectedStatus !== 'all',
                    fn ($items) => $items->filter(fn (StudentPlacement $placement): bool => $placement->overall_status === $selectedStatus),
                )
                ->sortBy(fn (StudentPlacement $placement): string => $placement->student->user->name,
                    SORT_NATURAL | SORT_FLAG_CASE)
                ->values();
        }

        return view('guru.completion-status.index', compact(
            'classes',
            'periods',
            'placements',
            'search',
            'selectedClassId',
            'selectedPeriod',
            'selectedSemester',
            'selectedStatus',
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

    private function materialStatus(int $progressCount, int $dailyCount, int $completedCount): string
    {
        if ($dailyCount === 0) {
            return self::STATUS_NOT_STARTED;
        }

        return $dailyCount === $progressCount && $completedCount === $progressCount
            ? self::STATUS_COMPLETE
            : self::STATUS_IN_PROGRESS;
    }

    private function overallStatus(string $tahfidzStatus, string $tilawahStatus): string
    {
        if ($tahfidzStatus === self::STATUS_NOT_STARTED && $tilawahStatus === self::STATUS_NOT_STARTED) {
            return self::STATUS_NOT_STARTED;
        }

        if ($tahfidzStatus === self::STATUS_COMPLETE && $tilawahStatus === self::STATUS_COMPLETE) {
            return self::STATUS_COMPLETE;
        }

        return self::STATUS_IN_PROGRESS;
    }
}
