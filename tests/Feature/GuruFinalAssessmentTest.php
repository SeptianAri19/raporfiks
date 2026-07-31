<?php

namespace Tests\Feature;

use App\Enums\AssessmentAchievement;
use App\Models\AcademicPeriod;
use App\Models\ClassAssignment;
use App\Models\Student;
use App\Models\StudentPlacement;
use App\Models\TahfidzFinalAssessment;
use App\Models\TahfidzProgressRecord;
use App\Models\Teacher;
use App\Models\TilawahFinalAssessment;
use App\Models\TilawahProgressRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuruFinalAssessmentTest extends TestCase
{
    use RefreshDatabase;

    private AcademicPeriod $period;

    private Teacher $teacher;

    private Teacher $otherTeacher;

    private StudentPlacement $placement;

    private StudentPlacement $otherPlacement;

    private TahfidzProgressRecord $tahfidzProgress;

    private TilawahProgressRecord $tilawahProgress;

    protected function setUp(): void
    {
        parent::setUp();

        $this->period = AcademicPeriod::create([
            'academic_year' => '2026/2027',
            'semester' => 'Ganjil',
            'is_active' => true,
        ]);
        $this->teacher = $this->createTeacher('Guru Satu', 'FINAL-01');
        $this->otherTeacher = $this->createTeacher('Guru Lain', 'FINAL-02');
        $this->placement = $this->createPlacement($this->teacher, 'VI-A', 'Siswa Satu', 'NIS-FINAL-01');
        $this->otherPlacement = $this->createPlacement($this->otherTeacher, 'VI-B', 'Siswa Lain', 'NIS-FINAL-02');
        $this->tahfidzProgress = $this->createTahfidzProgress($this->placement, $this->teacher);
        $this->tilawahProgress = $this->createTilawahProgress($this->placement, $this->teacher);
    }

    public function test_tahfidz_final_is_created_from_progress_without_reentering_competency(): void
    {
        $this->actingAs($this->teacher->user)
            ->post($this->tahfidzStoreUrl(), [
                ...$this->tahfidzPayload(),
                'assessment_date' => '1999-01-01',
                'juz' => 'Juz Palsu',
                'surah_or_description' => 'Surah Palsu',
                'teacher_id' => $this->otherTeacher->id,
                'student_placement_id' => $this->otherPlacement->id,
            ])
            ->assertRedirect($this->detailUrl('tahfidz'));

        $assessment = TahfidzFinalAssessment::sole();

        $this->assertSame($this->tahfidzProgress->id, $assessment->tahfidz_progress_record_id);
        $this->assertSame($this->placement->id, $assessment->student_placement_id);
        $this->assertSame($this->teacher->id, $assessment->teacher_id);
        $this->assertSame(AssessmentAchievement::JayyidJiddan->value, $assessment->final_achievement_category);
        $this->assertNull($assessment->final_score);
        $this->assertSame($this->tahfidzProgress->id, $assessment->progressRecord->id);
    }

    public function test_one_tahfidz_progress_can_only_have_one_final_assessment(): void
    {
        $this->actingAs($this->teacher->user)
            ->post($this->tahfidzStoreUrl(), $this->tahfidzPayload())
            ->assertRedirect();

        $this->post($this->tahfidzStoreUrl(), $this->tahfidzPayload([
            'final_achievement_category' => AssessmentAchievement::Mumtaz->value,
        ]))
            ->assertSessionHasErrors(['tahfidz_progress_record_id'], null, 'tahfidzFinal');

        $this->assertDatabaseCount('tahfidz_final_assessments', 1);
    }

    public function test_one_placement_can_have_multiple_finals_when_they_link_to_different_progress(): void
    {
        $secondTahfidzProgress = $this->createTahfidzProgress(
            $this->placement,
            $this->teacher,
            ['surah_or_description' => 'Kompetensi Tahfidz kedua'],
        );
        $secondTilawahProgress = $this->createTilawahProgress(
            $this->placement,
            $this->teacher,
            ['surah_or_description' => 'Kompetensi Tilawah kedua'],
        );

        TahfidzFinalAssessment::create([
            'tahfidz_progress_record_id' => $this->tahfidzProgress->id,
            'student_placement_id' => $this->placement->id,
            'teacher_id' => $this->teacher->id,
            'final_achievement_category' => AssessmentAchievement::Jayyid->value,
        ]);
        TahfidzFinalAssessment::create([
            'tahfidz_progress_record_id' => $secondTahfidzProgress->id,
            'student_placement_id' => $this->placement->id,
            'teacher_id' => $this->teacher->id,
            'final_achievement_category' => AssessmentAchievement::Mumtaz->value,
        ]);

        TilawahFinalAssessment::create([
            'tilawah_progress_record_id' => $this->tilawahProgress->id,
            'student_placement_id' => $this->placement->id,
            'teacher_id' => $this->teacher->id,
            ...collect($this->tilawahPayload())->except('tilawah_progress_record_id')->all(),
        ]);
        TilawahFinalAssessment::create([
            'tilawah_progress_record_id' => $secondTilawahProgress->id,
            'student_placement_id' => $this->placement->id,
            'teacher_id' => $this->teacher->id,
            ...collect($this->tilawahPayload())->except('tilawah_progress_record_id')->all(),
        ]);

        $this->assertDatabaseCount('tahfidz_final_assessments', 2);
        $this->assertDatabaseCount('tilawah_final_assessments', 2);
    }

    public function test_tahfidz_final_update_only_changes_final_values(): void
    {
        $assessment = $this->createTahfidzFinal();
        $otherProgress = $this->createTahfidzProgress($this->placement, $this->teacher, [
            'surah_or_description' => 'Kompetensi kedua',
        ]);

        $this->actingAs($this->teacher->user)
            ->put($this->tahfidzUpdateUrl($assessment), [
                'final_achievement_category' => AssessmentAchievement::Mumtaz->value,
                'tahfidz_progress_record_id' => $otherProgress->id,
                'teacher_id' => $this->otherTeacher->id,
                'student_placement_id' => $this->otherPlacement->id,
            ])
            ->assertRedirect();

        $assessment->refresh();
        $this->assertSame(AssessmentAchievement::Mumtaz->value, $assessment->final_achievement_category);
        $this->assertSame($this->tahfidzProgress->id, $assessment->tahfidz_progress_record_id);
        $this->assertSame($this->placement->id, $assessment->student_placement_id);
        $this->assertSame($this->teacher->id, $assessment->teacher_id);
    }

    public function test_tahfidz_final_can_be_deleted_without_deleting_progress(): void
    {
        $assessment = $this->createTahfidzFinal();

        $this->actingAs($this->teacher->user)
            ->delete($this->tahfidzDestroyUrl($assessment))
            ->assertRedirect();

        $this->assertDatabaseMissing('tahfidz_final_assessments', ['id' => $assessment->id]);
        $this->assertDatabaseHas('tahfidz_progress_records', ['id' => $this->tahfidzProgress->id]);
    }

    public function test_tahfidz_progress_with_final_assessment_cannot_be_deleted(): void
    {
        $assessment = $this->createTahfidzFinal();

        $this->actingAs($this->teacher->user)
            ->delete(route('guru.assessments.tahfidz-progress.destroy', [
                'studentPlacement' => $this->placement->id,
                'tahfidzProgressRecord' => $this->tahfidzProgress->id,
            ]))
            ->assertRedirect()
            ->assertSessionHas('error', 'Data perkembangan tidak dapat dihapus karena sudah memiliki penilaian akhir.');

        $this->assertDatabaseHas('tahfidz_progress_records', ['id' => $this->tahfidzProgress->id]);
        $this->assertDatabaseHas('tahfidz_final_assessments', ['id' => $assessment->id]);
    }

    public function test_tilawah_final_uses_direct_progress_relation_and_all_component_values(): void
    {
        $this->actingAs($this->teacher->user)
            ->post($this->tilawahStoreUrl(), [
                ...$this->tilawahPayload(),
                'assessment_date' => '1999-01-01',
                'juz' => 'Juz Palsu',
                'surah_or_description' => 'Surah Palsu',
                'teacher_id' => $this->otherTeacher->id,
                'student_placement_id' => $this->otherPlacement->id,
            ])
            ->assertRedirect();

        $assessment = TilawahFinalAssessment::sole();
        $this->assertSame($this->tilawahProgress->id, $assessment->tilawah_progress_record_id);
        $this->assertSame($this->placement->id, $assessment->student_placement_id);
        $this->assertSame($this->teacher->id, $assessment->teacher_id);
        $this->assertSame(AssessmentAchievement::Mumtaz->value, $assessment->fluency_final_achievement_category);
        $this->assertSame(AssessmentAchievement::JayyidJiddan->value, $assessment->tajwid_final_achievement_category);
        $this->assertSame(AssessmentAchievement::Jayyid->value, $assessment->makhraj_final_achievement_category);
        $this->assertNull($assessment->fluency_final_score);
    }

    public function test_tilawah_final_can_be_updated_deleted_and_protects_progress(): void
    {
        $assessment = $this->createTilawahFinal();

        $this->actingAs($this->teacher->user)
            ->put($this->tilawahUpdateUrl($assessment), $this->tilawahPayload([
                'tajwid_final_achievement_category' => AssessmentAchievement::Mumtaz->value,
                'tilawah_progress_record_id' => 999999,
            ]))
            ->assertRedirect();

        $this->assertSame(AssessmentAchievement::Mumtaz->value, $assessment->fresh()->tajwid_final_achievement_category);
        $this->assertSame($this->tilawahProgress->id, $assessment->fresh()->tilawah_progress_record_id);

        $this->delete(route('guru.assessments.tilawah-progress.destroy', [
            'studentPlacement' => $this->placement->id,
            'tilawahProgressRecord' => $this->tilawahProgress->id,
        ]))
            ->assertRedirect()
            ->assertSessionHas('error', 'Data perkembangan tidak dapat dihapus karena sudah memiliki penilaian akhir.');

        $this->delete($this->tilawahDestroyUrl($assessment))->assertRedirect();
        $this->assertDatabaseMissing('tilawah_final_assessments', ['id' => $assessment->id]);
        $this->assertDatabaseHas('tilawah_progress_records', ['id' => $this->tilawahProgress->id]);
    }

    public function test_progress_from_another_placement_is_rejected(): void
    {
        $otherTahfidz = $this->createTahfidzProgress($this->otherPlacement, $this->otherTeacher);
        $otherTilawah = $this->createTilawahProgress($this->otherPlacement, $this->otherTeacher);

        $this->actingAs($this->teacher->user)
            ->post($this->tahfidzStoreUrl(), $this->tahfidzPayload([
                'tahfidz_progress_record_id' => $otherTahfidz->id,
            ]))
            ->assertNotFound();
        $this->post($this->tilawahStoreUrl(), $this->tilawahPayload([
            'tilawah_progress_record_id' => $otherTilawah->id,
        ]))->assertNotFound();

        $this->assertDatabaseCount('tahfidz_final_assessments', 0);
        $this->assertDatabaseCount('tilawah_final_assessments', 0);
    }

    public function test_material_progress_ids_are_not_interchangeable(): void
    {
        $this->actingAs($this->teacher->user)
            ->post($this->tahfidzStoreUrl(), [
                'tilawah_progress_record_id' => $this->tilawahProgress->id,
                'final_achievement_category' => AssessmentAchievement::Mumtaz->value,
            ])
            ->assertSessionHasErrors(['tahfidz_progress_record_id'], null, 'tahfidzFinal');

        $this->post($this->tilawahStoreUrl(), [
            'tahfidz_progress_record_id' => $this->tahfidzProgress->id,
            ...$this->tilawahPayload(['tilawah_progress_record_id' => null]),
        ])->assertSessionHasErrors(['tilawah_progress_record_id'], null, 'tilawahFinal');
    }

    public function test_unrelated_teacher_admin_and_student_are_denied(): void
    {
        $assessment = $this->createTahfidzFinal();

        $this->actingAs($this->otherTeacher->user)
            ->post($this->tahfidzStoreUrl(), $this->tahfidzPayload())
            ->assertForbidden();
        $this->put($this->tahfidzUpdateUrl($assessment), $this->tahfidzPayload())->assertForbidden();
        $this->delete($this->tahfidzDestroyUrl($assessment))->assertNotFound();

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->postJson($this->tahfidzStoreUrl(), $this->tahfidzPayload())
            ->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'student']))
            ->postJson($this->tilawahStoreUrl(), $this->tilawahPayload())
            ->assertForbidden();
    }

    public function test_final_achievement_categories_are_validated(): void
    {
        $this->actingAs($this->teacher->user)
            ->post($this->tahfidzStoreUrl(), $this->tahfidzPayload(['final_achievement_category' => 'unknown']))
            ->assertSessionHasErrors(['final_achievement_category'], null, 'tahfidzFinal');

        foreach (['fluency_final_achievement_category', 'tajwid_final_achievement_category', 'makhraj_final_achievement_category'] as $field) {
            $this->post($this->tilawahStoreUrl(), $this->tilawahPayload([$field => 'unknown']))
                ->assertSessionHasErrors([$field], null, 'tilawahFinal');
        }
    }

    public function test_all_arabic_achievement_values_are_valid_for_final_assessments(): void
    {
        $this->actingAs($this->teacher->user);

        foreach (AssessmentAchievement::cases() as $index => $achievement) {
            $tahfidzProgress = $this->createTahfidzProgress(
                $this->placement,
                $this->teacher,
                ['juz' => 'Tahfidz '.($index + 1)],
            );
            $tilawahProgress = $this->createTilawahProgress(
                $this->placement,
                $this->teacher,
                ['juz' => 'Tilawah '.($index + 1)],
            );

            $this->post($this->tahfidzStoreUrl(), [
                'tahfidz_progress_record_id' => $tahfidzProgress->id,
                'final_achievement_category' => $achievement->value,
            ])->assertSessionDoesntHaveErrors();

            $this->post($this->tilawahStoreUrl(), [
                'tilawah_progress_record_id' => $tilawahProgress->id,
                'fluency_final_achievement_category' => $achievement->value,
                'tajwid_final_achievement_category' => $achievement->value,
                'makhraj_final_achievement_category' => $achievement->value,
            ])->assertSessionDoesntHaveErrors();

            $this->assertDatabaseHas('tahfidz_final_assessments', [
                'tahfidz_progress_record_id' => $tahfidzProgress->id,
                'final_achievement_category' => $achievement->value,
            ]);
            $this->assertDatabaseHas('tilawah_final_assessments', [
                'tilawah_progress_record_id' => $tilawahProgress->id,
                'fluency_final_achievement_category' => $achievement->value,
                'tajwid_final_achievement_category' => $achievement->value,
                'makhraj_final_achievement_category' => $achievement->value,
            ]);
        }
    }

    public function test_final_tab_lists_read_only_progress_and_only_final_inputs(): void
    {
        $this->createTilawahFinal();

        $response = $this->actingAs($this->teacher->user)
            ->get($this->detailUrl('tilawah'));

        $response
            ->assertOk()
            ->assertSeeText('Isi Penilaian Akhir')
            ->assertSeeText('Prestasi Harian')
            ->assertDontSeeText('Nilai Perkembangan')
            ->assertDontSeeText('Nilai Akhir Kelancaran')
            ->assertSeeText('Prestasi Akhir Makhraj')
            ->assertSeeText('مقبول — Maqbul: Nilai cukup, biasanya 60–69. Hafalan memenuhi standar minimum, tetapi masih memerlukan banyak perbaikan.')
            ->assertDontSeeText('Materi aktif')
            ->assertDontSeeText('Guru Pencatat')
            ->assertSee('class="detail-field"', false)
            ->assertSee('class="arabic-value', false)
            ->assertSee('unicode-bidi: isolate', false)
            ->assertDontSee('type="number"', false)
            ->assertSee('name="tilawah_progress_record_id"', false)
            ->assertSee('data-label-helper', false)
            ->assertDontSee('id="final_assessment_date"', false)
            ->assertDontSee('id="final_juz"', false)
            ->assertDontSee('id="final_description"', false);
    }

    public function test_legacy_final_records_remain_unmapped_and_untouched(): void
    {
        $legacyCategory = TahfidzProgressRecord::create([
            ...$this->tahfidzProgressData(),
            'student_placement_id' => $this->placement->id,
            'teacher_id' => $this->teacher->id,
            'category' => TahfidzProgressRecord::CATEGORY_FINAL,
            'surah_or_description' => 'Legacy category final',
        ]);
        $legacyDedicated = TahfidzFinalAssessment::create([
            'tahfidz_progress_record_id' => null,
            'student_placement_id' => $this->placement->id,
            'teacher_id' => $this->teacher->id,
            'final_score' => 77,
            'final_achievement' => 'Legacy dedicated',
        ]);

        $this->actingAs($this->teacher->user)
            ->post($this->tahfidzStoreUrl(), $this->tahfidzPayload())
            ->assertRedirect();

        $this->assertDatabaseHas('tahfidz_progress_records', ['id' => $legacyCategory->id]);
        $this->assertDatabaseHas('tahfidz_final_assessments', [
            'id' => $legacyDedicated->id,
            'tahfidz_progress_record_id' => null,
            'final_score' => 77,
        ]);
        $this->assertDatabaseCount('tahfidz_final_assessments', 2);
    }

    private function createTeacher(string $name, string $employeeNumber): Teacher
    {
        $user = User::factory()->create(['name' => $name, 'role' => 'guru']);

        return Teacher::create([
            'user_id' => $user->id,
            'employee_number' => $employeeNumber,
            'position' => 'Guru Al-Quran',
        ]);
    }

    private function createPlacement(
        Teacher $teacher,
        string $className,
        string $studentName,
        string $nis,
    ): StudentPlacement {
        $class = ClassAssignment::create([
            'academic_period_id' => $this->period->id,
            'class_name' => $className,
            'homeroom_teacher_id' => $teacher->user_id,
        ]);
        $studentUser = User::factory()->create(['name' => $studentName, 'role' => 'student']);
        $student = Student::create([
            'user_id' => $studentUser->id,
            'nis' => $nis,
            'class' => 'KELAS-LAMA',
        ]);
        $placement = StudentPlacement::create([
            'student_id' => $student->id,
            'academic_period_id' => $this->period->id,
            'class_assignment_id' => $class->id,
            'class' => $className,
            'academic_year' => $this->period->academic_year,
            'semester' => $this->period->semester,
        ]);
        $placement->teachers()->attach($teacher->id);

        return $placement;
    }

    private function createTahfidzProgress(
        StudentPlacement $placement,
        Teacher $teacher,
        array $overrides = [],
    ): TahfidzProgressRecord {
        return TahfidzProgressRecord::create(array_merge($this->tahfidzProgressData(), [
            'student_placement_id' => $placement->id,
            'teacher_id' => $teacher->id,
        ], $overrides));
    }

    private function createTilawahProgress(
        StudentPlacement $placement,
        Teacher $teacher,
        array $overrides = [],
    ): TilawahProgressRecord {
        return TilawahProgressRecord::create(array_merge($this->tilawahProgressData(), [
            'student_placement_id' => $placement->id,
            'teacher_id' => $teacher->id,
        ], $overrides));
    }

    private function createTahfidzFinal(): TahfidzFinalAssessment
    {
        return TahfidzFinalAssessment::create([
            'tahfidz_progress_record_id' => $this->tahfidzProgress->id,
            'student_placement_id' => $this->placement->id,
            'teacher_id' => $this->teacher->id,
            'final_achievement_category' => AssessmentAchievement::JayyidJiddan->value,
        ]);
    }

    private function createTilawahFinal(): TilawahFinalAssessment
    {
        return TilawahFinalAssessment::create([
            'tilawah_progress_record_id' => $this->tilawahProgress->id,
            'student_placement_id' => $this->placement->id,
            'teacher_id' => $this->teacher->id,
            ...collect($this->tilawahPayload())->except('tilawah_progress_record_id')->all(),
        ]);
    }

    private function tahfidzProgressData(): array
    {
        return [
            'assessment_date' => '2026-07-19',
            'juz' => 'Juz 30',
            'surah_or_description' => 'An-Naba',
            'daily_achievement_category' => AssessmentAchievement::JayyidJiddan->value,
        ];
    }

    private function tilawahProgressData(): array
    {
        return [
            'assessment_date' => '2026-07-19',
            'juz' => 'Juz 3',
            'surah_or_description' => 'Al-Baqarah',
            'fluency_achievement_category' => AssessmentAchievement::JayyidJiddan->value,
            'tajwid_achievement_category' => AssessmentAchievement::Jayyid->value,
            'makhraj_achievement_category' => AssessmentAchievement::Maqbul->value,
        ];
    }

    private function tahfidzPayload(array $overrides = []): array
    {
        return array_merge([
            'tahfidz_progress_record_id' => $this->tahfidzProgress->id,
            'final_achievement_category' => AssessmentAchievement::JayyidJiddan->value,
        ], $overrides);
    }

    private function tilawahPayload(array $overrides = []): array
    {
        return array_merge([
            'tilawah_progress_record_id' => $this->tilawahProgress->id,
            'fluency_final_achievement_category' => AssessmentAchievement::Mumtaz->value,
            'tajwid_final_achievement_category' => AssessmentAchievement::JayyidJiddan->value,
            'makhraj_final_achievement_category' => AssessmentAchievement::Jayyid->value,
        ], $overrides);
    }

    private function detailUrl(string $material): string
    {
        return route('guru.assessments.students.show', [
            'material' => $material,
            'studentPlacement' => $this->placement->id,
            'tab' => 'final',
        ]);
    }

    private function tahfidzStoreUrl(): string
    {
        return route('guru.assessments.tahfidz-final-assessment.store', [
            'studentPlacement' => $this->placement->id,
        ]);
    }

    private function tahfidzUpdateUrl(TahfidzFinalAssessment $assessment): string
    {
        return route('guru.assessments.tahfidz-final-assessment.update', [
            'studentPlacement' => $this->placement->id,
            'tahfidzFinalAssessmentRecord' => $assessment->id,
        ]);
    }

    private function tahfidzDestroyUrl(TahfidzFinalAssessment $assessment): string
    {
        return route('guru.assessments.tahfidz-final-assessment.destroy', [
            'studentPlacement' => $this->placement->id,
            'tahfidzFinalAssessmentRecord' => $assessment->id,
        ]);
    }

    private function tilawahStoreUrl(): string
    {
        return route('guru.assessments.tilawah-final-assessment.store', [
            'studentPlacement' => $this->placement->id,
        ]);
    }

    private function tilawahUpdateUrl(TilawahFinalAssessment $assessment): string
    {
        return route('guru.assessments.tilawah-final-assessment.update', [
            'studentPlacement' => $this->placement->id,
            'tilawahFinalAssessmentRecord' => $assessment->id,
        ]);
    }

    private function tilawahDestroyUrl(TilawahFinalAssessment $assessment): string
    {
        return route('guru.assessments.tilawah-final-assessment.destroy', [
            'studentPlacement' => $this->placement->id,
            'tilawahFinalAssessmentRecord' => $assessment->id,
        ]);
    }
}
