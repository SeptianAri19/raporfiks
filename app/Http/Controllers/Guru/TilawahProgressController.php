<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Http\Requests\TilawahProgressRequest;
use App\Models\StudentPlacement;
use App\Models\Teacher;
use App\Models\TilawahProgressRecord;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TilawahProgressController extends Controller
{
    public function store(TilawahProgressRequest $request, int $studentPlacement): RedirectResponse
    {
        [$placement, $teacher] = $this->authorizedContext($request, $studentPlacement);

        $placement->tilawahProgressRecords()->create([
            ...$request->validated(),
            'teacher_id' => $teacher->id,
        ]);

        return $this->redirectToDetail($placement)
            ->with('success', 'Prestasi harian Tilawah berhasil ditambahkan.');
    }

    public function update(
        TilawahProgressRequest $request,
        int $studentPlacement,
        int $tilawahProgressRecord,
    ): RedirectResponse {
        [$placement] = $this->authorizedContext($request, $studentPlacement);
        $record = $this->recordForPlacement($placement, $tilawahProgressRecord);

        $record->update($request->validated());

        return $this->redirectToDetail($placement)
            ->with('success', 'Prestasi harian Tilawah berhasil diperbarui.');
    }

    public function destroy(
        Request $request,
        int $studentPlacement,
        int $tilawahProgressRecord,
    ): RedirectResponse {
        [$placement] = $this->authorizedContext($request, $studentPlacement);
        $record = $this->recordForPlacement($placement, $tilawahProgressRecord);

        if ($record->finalAssessment()->exists()) {
            return $this->redirectToDetail($placement)
                ->with('error', 'Data perkembangan tidak dapat dihapus karena sudah memiliki penilaian akhir.');
        }

        $record->delete();

        return $this->redirectToDetail($placement)
            ->with('success', 'Prestasi harian Tilawah berhasil dihapus.');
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
        int $tilawahProgressRecord,
    ): TilawahProgressRecord {
        return $placement->tilawahProgressRecords()
            ->whereKey($tilawahProgressRecord)
            ->firstOrFail();
    }

    private function redirectToDetail(StudentPlacement $placement): RedirectResponse
    {
        return redirect()->route('guru.assessments.students.show', [
            'material' => 'tilawah',
            'studentPlacement' => $placement->id,
            'tab' => 'daily',
        ]);
    }
}
