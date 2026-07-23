<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\AdminDashboardRequest;
use App\Models\AcademicPeriod;
use App\Models\ClassAssignment;
use App\Models\StudentPlacement;
use App\Support\AssessmentCompletion;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class DashboardController extends Controller
{
    public function index(AdminDashboardRequest $request): View
    {
        $validated = $request->validated();
        $periods = AcademicPeriod::query()
            ->select(['id', 'academic_year', 'semester', 'is_active'])
            ->orderByDesc('academic_year')
            ->orderBy('semester')
            ->get();
        $years = $periods->pluck('academic_year')->unique()->values();
        $defaultPeriod = $periods->firstWhere('is_active', true) ?? $periods->first();

        $selectedYear = $validated['academic_year'] ?? $defaultPeriod?->academic_year;
        $periodSemesters = $periods
            ->where('academic_year', $selectedYear)
            ->pluck('semester')
            ->unique()
            ->values();
        $defaultSemester = $defaultPeriod !== null && $defaultPeriod->academic_year === $selectedYear
            ? $defaultPeriod->semester
            : $periodSemesters->first();
        $selectedSemester = $validated['semester'] ?? $defaultSemester;
        $semesters = collect(['Ganjil', 'Genap']);
        $selectedPeriod = $periods->first(fn (AcademicPeriod $period): bool => $period->academic_year === $selectedYear
            && $period->semester === $selectedSemester
        );

        if (($selectedYear !== null || $selectedSemester !== null) && $selectedPeriod === null) {
            throw ValidationException::withMessages([
                'semester' => 'Kombinasi tahun ajaran dan semester tidak tersedia.',
            ]);
        }

        $selectedClassId = isset($validated['class_assignment_id'])
            ? (int) $validated['class_assignment_id']
            : null;
        $selectedStatus = $validated['status'] ?? 'all';
        $classes = collect();
        $classSummaries = collect();
        $studentProgress = $this->emptyPaginator($request);
        $statistics = [
            'students' => 0,
            'classes' => 0,
            'not_started' => 0,
            'in_progress' => 0,
            'complete' => 0,
        ];

        if ($selectedPeriod !== null) {
            $classes = $this->classSummaries($selectedPeriod);

            if ($selectedClassId !== null && ! $classes->contains('id', $selectedClassId)) {
                throw ValidationException::withMessages([
                    'class_assignment_id' => 'Kelas tidak tersedia pada periode yang dipilih.',
                ]);
            }

            $classSummaries = $selectedClassId === null
                ? $classes
                : $classes->where('id', $selectedClassId)->values();

            $statistics = [
                'students' => (int) $classSummaries->sum('students_count'),
                'classes' => $classSummaries->count(),
                'not_started' => (int) $classSummaries->sum('not_started_count'),
                'in_progress' => (int) $classSummaries->sum('in_progress_count'),
                'complete' => (int) $classSummaries->sum('complete_count'),
            ];

            $studentProgress = $this->studentProgress(
                $selectedPeriod,
                $selectedClassId,
                $selectedStatus,
            );
        }

        return view('admin.dashboard', compact(
            'classes',
            'classSummaries',
            'periods',
            'selectedClassId',
            'selectedPeriod',
            'selectedSemester',
            'selectedStatus',
            'selectedYear',
            'semesters',
            'statistics',
            'studentProgress',
            'years',
        ));
    }

    private function classSummaries(AcademicPeriod $period): Collection
    {
        return ClassAssignment::query()
            ->select(['id', 'academic_period_id', 'class_name', 'homeroom_teacher_id'])
            ->with('homeroomTeacher:id,name')
            ->withCount([
                'placements as students_count' => fn (Builder $placements) => $placements
                    ->where('academic_period_id', $period->id),
                'placements as not_started_count' => fn (Builder $placements) => $this
                    ->whereNotStarted($placements->where('academic_period_id', $period->id)),
                'placements as complete_count' => fn (Builder $placements) => $this
                    ->whereComplete($placements->where('academic_period_id', $period->id)),
            ])
            ->where('academic_period_id', $period->id)
            ->whereHas('placements', fn (Builder $placements) => $placements
                ->where('academic_period_id', $period->id))
            ->orderBy('class_name')
            ->get()
            ->each(function (ClassAssignment $class): void {
                $inProgress = $class->students_count
                    - $class->not_started_count
                    - $class->complete_count;
                $class->setAttribute('in_progress_count', $inProgress);
                $class->setAttribute(
                    'completion_percentage',
                    $class->students_count === 0
                        ? 0
                        : (int) round(($class->complete_count / $class->students_count) * 100),
                );
            });
    }

    private function studentProgress(
        AcademicPeriod $period,
        ?int $classAssignmentId,
        string $status,
    ): LengthAwarePaginator {
        $query = StudentPlacement::query()
            ->select('student_placements.*')
            ->join('students', 'student_placements.student_id', '=', 'students.id')
            ->join('users', 'students.user_id', '=', 'users.id')
            ->with([
                'student.user:id,name',
                'classAssignment:id,class_name,homeroom_teacher_id',
                'classAssignment.homeroomTeacher:id,name',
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
            ->where('student_placements.academic_period_id', $period->id)
            ->when($classAssignmentId !== null, fn (Builder $placements) => $placements
                ->where('student_placements.class_assignment_id', $classAssignmentId))
            ->when($status !== 'all', fn (Builder $placements) => $this
                ->whereStatus($placements, $status))
            ->orderBy('users.name');

        $paginator = $query->paginate(15)->withQueryString();
        $paginator->getCollection()->each(function (StudentPlacement $placement): void {
            $placement->setAttribute(
                'tahfidz_percentage',
                $this->percentage($placement->tahfidz_final_count, $placement->tahfidz_progress_count),
            );
            $placement->setAttribute(
                'tilawah_percentage',
                $this->percentage($placement->tilawah_final_count, $placement->tilawah_progress_count),
            );
            $placement->setAttribute('monitoring_status', $this->status($placement));
        });

        return $paginator;
    }

    private function whereStatus(Builder $query, string $status): Builder
    {
        return match ($status) {
            'belum_mulai' => $this->whereNotStarted($query),
            'selesai' => $this->whereComplete($query),
            'proses' => $this->whereInProgress($query),
        };
    }

    private function whereNotStarted(Builder $query): Builder
    {
        return $query
            ->whereDoesntHave('tahfidzProgressRecords', fn (Builder $records) => AssessmentCompletion::tahfidzDailyFilled($records))
            ->whereDoesntHave('tilawahProgressRecords', fn (Builder $records) => AssessmentCompletion::tilawahDailyFilled($records));
    }

    private function whereComplete(Builder $query): Builder
    {
        return $query
            ->whereHas('tahfidzProgressRecords', fn (Builder $records) => AssessmentCompletion::tahfidzDailyFilled($records))
            ->whereDoesntHave('tahfidzProgressRecords', fn (Builder $records) => $records
                ->tap(fn (Builder $query) => AssessmentCompletion::tahfidzIncomplete($query)))
            ->whereHas('tilawahProgressRecords', fn (Builder $records) => AssessmentCompletion::tilawahDailyFilled($records))
            ->whereDoesntHave('tilawahProgressRecords', fn (Builder $records) => $records
                ->tap(fn (Builder $query) => AssessmentCompletion::tilawahIncomplete($query)));
    }

    private function whereInProgress(Builder $query): Builder
    {
        return $query
            ->where(function (Builder $records): void {
                $records
                    ->whereHas('tahfidzProgressRecords', fn (Builder $progress) => AssessmentCompletion::tahfidzDailyFilled($progress))
                    ->orWhereHas('tilawahProgressRecords', fn (Builder $progress) => AssessmentCompletion::tilawahDailyFilled($progress));
            })
            ->where(function (Builder $records): void {
                $records
                    ->whereDoesntHave('tahfidzProgressRecords', fn (Builder $progress) => AssessmentCompletion::tahfidzDailyFilled($progress))
                    ->orWhereHas('tahfidzProgressRecords', fn (Builder $progress) => $progress
                        ->tap(fn (Builder $query) => AssessmentCompletion::tahfidzIncomplete($query)))
                    ->orWhereDoesntHave('tilawahProgressRecords', fn (Builder $progress) => AssessmentCompletion::tilawahDailyFilled($progress))
                    ->orWhereHas('tilawahProgressRecords', fn (Builder $progress) => $progress
                        ->tap(fn (Builder $query) => AssessmentCompletion::tilawahIncomplete($query)));
            });
    }

    private function status(StudentPlacement $placement): string
    {
        $totalDaily = $placement->tahfidz_daily_count + $placement->tilawah_daily_count;
        $tahfidzComplete = $placement->tahfidz_progress_count > 0
            && $placement->tahfidz_daily_count === $placement->tahfidz_progress_count
            && $placement->tahfidz_final_count === $placement->tahfidz_progress_count;
        $tilawahComplete = $placement->tilawah_progress_count > 0
            && $placement->tilawah_daily_count === $placement->tilawah_progress_count
            && $placement->tilawah_final_count === $placement->tilawah_progress_count;

        return match (true) {
            $totalDaily === 0 => 'belum_mulai',
            $tahfidzComplete && $tilawahComplete => 'selesai',
            default => 'proses',
        };
    }

    private function percentage(int $completed, int $total): int
    {
        return $total === 0 ? 0 : (int) round(($completed / $total) * 100);
    }

    private function emptyPaginator(AdminDashboardRequest $request): LengthAwarePaginator
    {
        return new LengthAwarePaginator(
            items: [],
            total: 0,
            perPage: 15,
            currentPage: max(1, $request->integer('page', 1)),
            options: ['path' => $request->url(), 'query' => $request->query()],
        );
    }
}
