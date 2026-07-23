<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\StudentPlacement;
use App\Services\ReportDataService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $student = $request->user()->student()->with('user')->firstOrFail();
        $placements = $student->placements()
            ->select('student_placements.*')
            ->join('academic_periods', 'academic_periods.id', '=', 'student_placements.academic_period_id')
            ->with([
                'academicPeriod:id,academic_year,semester',
                'classAssignment:id,class_name',
            ])
            ->orderByDesc('academic_periods.academic_year')
            ->orderByRaw("CASE academic_periods.semester WHEN 'Genap' THEN 2 WHEN 'Ganjil' THEN 1 ELSE 0 END DESC")
            ->orderByDesc('student_placements.id')
            ->get()
            ->values();

        return view('student.dashboard', compact('placements', 'student'));
    }

    public function showRaport(
        Request $request,
        ReportDataService $reportData,
        int $studentPlacement,
    ): View {
        $placement = $this->ownedPlacement($request, $reportData, $studentPlacement);
        $data = $reportData->data($placement);
        $tahfidzGroups = $data['tahfidzGroups'];
        $tilawahGroups = $data['tilawahGroups'];

        return view('student.raport-show', compact(
            'placement',
            'tahfidzGroups',
            'tilawahGroups',
        ));
    }

    public function legacyPreviewRaport(
        Request $request,
        string $year,
        string $semester,
    ): RedirectResponse {
        $request->merge(['year' => $year, 'semester' => $semester]);
        $validated = $request->validate([
            'year' => ['required', 'string', 'max:9', 'regex:/^\d{4}[-\/]\d{4}$/'],
            'semester' => ['required', 'in:Ganjil,Genap'],
        ]);

        $student = $request->user()->student()->firstOrFail();
        $placements = StudentPlacement::query()
            ->where('student_id', $student->id)
            ->whereHas('academicPeriod', fn (Builder $periods) => $periods
                ->where('academic_year', str_replace('-', '/', $validated['year']))
                ->where('semester', $validated['semester']))
            ->get(['id']);

        abort_if($placements->isEmpty(), 404);

        if ($placements->count() > 1) {
            return redirect()->route('student.dashboard')
                ->with('error', 'Pilih kelas dan periode rapor yang ingin dilihat.');
        }

        return redirect()->route('student.raports.preview', [
            'studentPlacement' => $placements->first()->id,
        ]);
    }

    private function ownedPlacement(
        Request $request,
        ReportDataService $reportData,
        int $studentPlacement,
    ): StudentPlacement {
        $placement = $reportData->placement($studentPlacement);
        $student = $request->user()->student()->firstOrFail();

        abort_unless($placement->student_id === $student->id, 404);

        return $placement;
    }
}
