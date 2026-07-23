<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Http\Requests\TahfidzFinalAssessmentRequest;
use App\Http\Requests\TilawahFinalAssessmentRequest;
use App\Models\StudentPlacement;
use App\Models\TahfidzFinalAssessment;
use App\Models\Teacher;
use App\Models\TilawahFinalAssessment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class FinalAssessmentController extends Controller
{
    public function storeTahfidz(
        TahfidzFinalAssessmentRequest $request,
        int $studentPlacement,
    ): RedirectResponse {
        [$placement, $teacher] = $this->authorizedContext($request, $studentPlacement);
        $progress = $placement->tahfidzProgressRecords()
            ->whereKey($request->integer('tahfidz_progress_record_id'))
            ->firstOrFail();

        $progress->finalAssessment()->create([
            'student_placement_id' => $progress->student_placement_id,
            'teacher_id' => $teacher->id,
            ...$request->safe()->only(['final_achievement_category']),
        ]);

        return $this->redirectToDetail($placement, 'tahfidz')
            ->with('success', 'Penilaian akhir Tahfidz berhasil ditambahkan.');
    }

    public function updateTahfidz(
        TahfidzFinalAssessmentRequest $request,
        int $studentPlacement,
        int $tahfidzFinalAssessmentRecord,
    ): RedirectResponse {
        [$placement] = $this->authorizedContext($request, $studentPlacement);
        $assessment = $this->tahfidzAssessment($placement, $tahfidzFinalAssessmentRecord);

        $assessment->update($request->safe()->only(['final_achievement_category']));

        return $this->redirectToDetail($placement, 'tahfidz')
            ->with('success', 'Penilaian akhir Tahfidz berhasil diperbarui.');
    }

    public function destroyTahfidz(
        Request $request,
        int $studentPlacement,
        int $tahfidzFinalAssessmentRecord,
    ): RedirectResponse {
        [$placement] = $this->authorizedContext($request, $studentPlacement);
        $this->tahfidzAssessment($placement, $tahfidzFinalAssessmentRecord)->delete();

        return $this->redirectToDetail($placement, 'tahfidz')
            ->with('success', 'Penilaian akhir Tahfidz berhasil dihapus.');
    }

    public function storeTilawah(
        TilawahFinalAssessmentRequest $request,
        int $studentPlacement,
    ): RedirectResponse {
        [$placement, $teacher] = $this->authorizedContext($request, $studentPlacement);
        $progress = $placement->tilawahProgressRecords()
            ->whereKey($request->integer('tilawah_progress_record_id'))
            ->firstOrFail();

        $progress->finalAssessment()->create([
            'student_placement_id' => $progress->student_placement_id,
            'teacher_id' => $teacher->id,
            ...$request->safe()->only($this->tilawahFields()),
        ]);

        return $this->redirectToDetail($placement, 'tilawah')
            ->with('success', 'Penilaian akhir Tilawah berhasil ditambahkan.');
    }

    public function updateTilawah(
        TilawahFinalAssessmentRequest $request,
        int $studentPlacement,
        int $tilawahFinalAssessmentRecord,
    ): RedirectResponse {
        [$placement] = $this->authorizedContext($request, $studentPlacement);
        $assessment = $this->tilawahAssessment($placement, $tilawahFinalAssessmentRecord);

        $assessment->update($request->safe()->only($this->tilawahFields()));

        return $this->redirectToDetail($placement, 'tilawah')
            ->with('success', 'Penilaian akhir Tilawah berhasil diperbarui.');
    }

    public function destroyTilawah(
        Request $request,
        int $studentPlacement,
        int $tilawahFinalAssessmentRecord,
    ): RedirectResponse {
        [$placement] = $this->authorizedContext($request, $studentPlacement);
        $this->tilawahAssessment($placement, $tilawahFinalAssessmentRecord)->delete();

        return $this->redirectToDetail($placement, 'tilawah')
            ->with('success', 'Penilaian akhir Tilawah berhasil dihapus.');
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

    private function tahfidzAssessment(
        StudentPlacement $placement,
        int $assessmentId,
    ): TahfidzFinalAssessment {
        return TahfidzFinalAssessment::query()
            ->whereKey($assessmentId)
            ->where('student_placement_id', $placement->id)
            ->whereNotNull('tahfidz_progress_record_id')
            ->whereHas('progressRecord', fn (Builder $progress) => $progress
                ->where('student_placement_id', $placement->id)
                ->where('category', 'perkembangan'))
            ->firstOrFail();
    }

    private function tilawahAssessment(
        StudentPlacement $placement,
        int $assessmentId,
    ): TilawahFinalAssessment {
        return TilawahFinalAssessment::query()
            ->whereKey($assessmentId)
            ->where('student_placement_id', $placement->id)
            ->whereNotNull('tilawah_progress_record_id')
            ->whereHas('progressRecord', fn (Builder $progress) => $progress
                ->where('student_placement_id', $placement->id)
                ->where('category', 'perkembangan'))
            ->firstOrFail();
    }

    /**
     * @return array<int, string>
     */
    private function tilawahFields(): array
    {
        return [
            'fluency_final_achievement_category',
            'tajwid_final_achievement_category',
            'makhraj_final_achievement_category',
        ];
    }

    private function redirectToDetail(StudentPlacement $placement, string $material): RedirectResponse
    {
        return redirect()->route('guru.assessments.students.show', [
            'material' => $material,
            'studentPlacement' => $placement->id,
            'tab' => 'final',
        ]);
    }
}
