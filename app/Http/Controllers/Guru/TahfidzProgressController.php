<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Http\Requests\TahfidzProgressRequest;
use App\Models\StudentPlacement;
use App\Models\TahfidzProgressRecord;
use App\Models\Teacher;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TahfidzProgressController extends Controller
{
    public function store(TahfidzProgressRequest $request, int $studentPlacement): RedirectResponse
    {
        [$placement, $teacher] = $this->authorizedContext($request, $studentPlacement);

        $placement->tahfidzProgressRecords()->create([
            ...$request->validated(),
            'teacher_id' => $teacher->id,
        ]);

        return $this->redirectToDetail($placement)
            ->with('success', 'Prestasi harian Tahfidz berhasil ditambahkan.');
    }

    public function update(
        TahfidzProgressRequest $request,
        int $studentPlacement,
        int $tahfidzProgressRecord,
    ): RedirectResponse {
        [$placement] = $this->authorizedContext($request, $studentPlacement);
        $record = $this->recordForPlacement($placement, $tahfidzProgressRecord);

        $record->update($request->validated());

        return $this->redirectToDetail($placement)
            ->with('success', 'Prestasi harian Tahfidz berhasil diperbarui.');
    }

    public function destroy(
        Request $request,
        int $studentPlacement,
        int $tahfidzProgressRecord,
    ): RedirectResponse {
        [$placement] = $this->authorizedContext($request, $studentPlacement);
        $record = $this->recordForPlacement($placement, $tahfidzProgressRecord);

        if ($record->finalAssessment()->exists()) {
            return $this->redirectToDetail($placement)
                ->with('error', 'Data perkembangan tidak dapat dihapus karena sudah memiliki penilaian akhir.');
        }

        $record->delete();

        return $this->redirectToDetail($placement)
            ->with('success', 'Prestasi harian Tahfidz berhasil dihapus.');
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
        int $tahfidzProgressRecord,
    ): TahfidzProgressRecord {
        return $placement->tahfidzProgressRecords()
            ->whereKey($tahfidzProgressRecord)
            ->firstOrFail();
    }

    private function redirectToDetail(StudentPlacement $placement): RedirectResponse
    {
        return redirect()->route('guru.assessments.students.show', [
            'material' => 'tahfidz',
            'studentPlacement' => $placement->id,
            'tab' => 'daily',
        ]);
    }
}
