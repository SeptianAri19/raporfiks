<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Http\Requests\HadistProgressRequest;
use App\Models\HadistProgressRecord;
use App\Models\StudentPlacement;
use App\Models\Teacher;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class HadistProgressController extends Controller
{
    public function store(HadistProgressRequest $request, int $studentPlacement): RedirectResponse
    {
        [$placement, $teacher] = $this->authorizedContext($request, $studentPlacement);

        $placement->hadistProgressRecords()->create([
            ...$request->validated(),
            'teacher_id' => $teacher->id,
        ]);

        return $this->redirectToDetail($placement)
            ->with('success', 'Prestasi harian Hadist berhasil ditambahkan.');
    }

    public function update(
        HadistProgressRequest $request,
        int $studentPlacement,
        int $hadistProgressRecord,
    ): RedirectResponse {
        [$placement] = $this->authorizedContext($request, $studentPlacement);
        $record = $this->recordForPlacement($placement, $hadistProgressRecord);

        $record->update($request->validated());

        return $this->redirectToDetail($placement)
            ->with('success', 'Prestasi harian Hadist berhasil diperbarui.');
    }

    public function destroy(
        Request $request,
        int $studentPlacement,
        int $hadistProgressRecord,
    ): RedirectResponse {
        [$placement] = $this->authorizedContext($request, $studentPlacement);
        $record = $this->recordForPlacement($placement, $hadistProgressRecord);
        $record->delete();

        return $this->redirectToDetail($placement)
            ->with('success', 'Prestasi harian Hadist berhasil dihapus.');
    }

    /**
     * @return array{StudentPlacement, Teacher}
     */
    private function authorizedContext(Request $request, int $studentPlacement): array
    {
        $teacher = $request->user()->teacher()->firstOrFail();
        $placement = StudentPlacement::query()
            ->whereKey($studentPlacement)
            ->whereHas('academicPeriod', fn (Builder $periods) => $periods->where('is_active', true))
            ->whereHas('teachers', fn (Builder $teachers) => $teachers->whereKey($teacher->id))
            ->firstOrFail();

        return [$placement, $teacher];
    }

    private function recordForPlacement(
        StudentPlacement $placement,
        int $hadistProgressRecord,
    ): HadistProgressRecord {
        return $placement->hadistProgressRecords()
            ->whereKey($hadistProgressRecord)
            ->firstOrFail();
    }

    private function redirectToDetail(StudentPlacement $placement): RedirectResponse
    {
        return redirect()->route('guru.assessments.students.show', [
            'material' => 'hadist',
            'studentPlacement' => $placement->id,
            'tab' => 'daily',
        ]);
    }
}
