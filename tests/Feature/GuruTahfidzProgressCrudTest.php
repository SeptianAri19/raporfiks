<?php

namespace Tests\Feature;

use App\Enums\AssessmentAchievement;
use App\Models\AcademicPeriod;
use App\Models\ClassAssignment;
use App\Models\Student;
use App\Models\StudentPlacement;
use App\Models\TahfidzProgressRecord;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuruTahfidzProgressCrudTest extends TestCase
{
    use RefreshDatabase;

    private AcademicPeriod $period;

    private Teacher $teacher;

    private Teacher $otherTeacher;

    private StudentPlacement $placement;

    private StudentPlacement $otherPlacement;

    protected function setUp(): void
    {
        parent::setUp();

        $this->period = AcademicPeriod::create([
            'academic_year' => '2026/2027',
            'semester' => 'Ganjil',
            'is_active' => true,
        ]);
        $this->teacher = $this->createTeacher('Guru Tahfidz', 'G-CRUD-001');
        $this->otherTeacher = $this->createTeacher('Guru Lain', 'G-CRUD-002');
        $this->placement = $this->createPlacement($this->teacher, 'VII-A', 'Aisyah', 'NIS-001');
        $this->otherPlacement = $this->createPlacement($this->otherTeacher, 'VIII-B', 'Bilal', 'NIS-002');
    }

    public function test_authorized_teacher_can_open_tahfidz_create_popup(): void
    {
        $this->actingAs($this->teacher->user)
            ->get($this->detailUrl())
            ->assertOk()
            ->assertSee('id="tahfidz-modal"', false)
            ->assertSee('data-open-tahfidz-create', false)
            ->assertSeeText('Tambah Prestasi Tahfidz')
            ->assertSeeText('Tanggal Penilaian')
            ->assertSeeText('Surah/Keterangan')
            ->assertSeeText('Contoh: Juz 30')
            ->assertSeeText('Contoh: Al-Ikhlas - Al-Falaq')
            ->assertSee('data-label-helper', false)
            ->assertSee('data-helper-text', false)
            ->assertDontSee('placeholder="Contoh:', false)
            ->assertSeeText('ممتاز — Mumtaz: Nilai tertinggi atau istimewa, biasanya 90–100. Hafalan sangat lancar dan minim kesalahan.')
            ->assertSeeText('ناقص — Naqish: Nilai belum memenuhi standar, biasanya di bawah 60. Memerlukan bimbingan dan pengulangan hafalan.')
            ->assertDontSee('type="number"', false);
    }

    public function test_teacher_can_store_tahfidz_progress_and_teacher_id_cannot_be_spoofed(): void
    {
        $response = $this->actingAs($this->teacher->user)
            ->post($this->storeUrl(), $this->payload([
                'teacher_id' => $this->otherTeacher->id,
                'student_id' => $this->otherPlacement->student_id,
            ]));

        $response->assertRedirect($this->detailUrl(['tab' => 'daily']))
            ->assertSessionHas('success');

        $record = TahfidzProgressRecord::sole();
        $this->assertSame($this->placement->id, $record->student_placement_id);
        $this->assertSame($this->teacher->id, $record->teacher_id);
    }

    public function test_second_input_creates_new_record_without_overwriting_first(): void
    {
        $this->actingAs($this->teacher->user)
            ->post($this->storeUrl(), $this->payload(['juz' => 'Juz Pertama']))
            ->assertRedirect();
        $first = TahfidzProgressRecord::sole();

        $this->post($this->storeUrl(), $this->payload(['juz' => 'Juz Kedua']))
            ->assertRedirect();

        $this->assertDatabaseCount('tahfidz_progress_records', 2);
        $this->assertSame('Juz Pertama', $first->fresh()->juz);
        $this->assertDatabaseHas('tahfidz_progress_records', ['juz' => 'Juz Kedua']);
    }

    public function test_unknown_achievement_category_is_rejected(): void
    {
        $this->actingAs($this->teacher->user)
            ->from($this->detailUrl())
            ->post($this->storeUrl(), $this->payload(['daily_achievement_category' => 'unknown']))
            ->assertRedirect($this->detailUrl())
            ->assertSessionHasErrors(['daily_achievement_category']);

        $this->assertDatabaseCount('tahfidz_progress_records', 0);
    }

    public function test_legacy_rasib_value_is_not_accepted_for_new_input(): void
    {
        $this->actingAs($this->teacher->user)
            ->from($this->detailUrl())
            ->post($this->storeUrl(), $this->payload([
                'daily_achievement_category' => 'راسب',
            ]))
            ->assertRedirect($this->detailUrl())
            ->assertSessionHasErrors(['daily_achievement_category']);

        $this->assertDatabaseCount('tahfidz_progress_records', 0);
    }

    public function test_all_arabic_achievement_values_are_valid_and_stored_unchanged(): void
    {
        $this->actingAs($this->teacher->user);

        foreach (AssessmentAchievement::cases() as $index => $achievement) {
            $this->post($this->storeUrl(), $this->payload([
                'juz' => 'Juz '.($index + 1),
                'daily_achievement_category' => $achievement->value,
            ]))->assertSessionDoesntHaveErrors();

            $this->assertDatabaseHas('tahfidz_progress_records', [
                'juz' => 'Juz '.($index + 1),
                'daily_achievement_category' => $achievement->value,
            ]);
        }
    }

    public function test_legacy_latin_record_is_displayed_and_normalized_for_editing(): void
    {
        $record = $this->createRecord($this->placement, $this->teacher, [
            'daily_achievement_category' => 'jayyid_jiddan',
        ]);

        $this->actingAs($this->teacher->user)
            ->get($this->detailUrl())
            ->assertOk()
            ->assertSeeText('جيد جدا')
            ->assertSee('data-daily-achievement-category="جيد جدا"', false);

        $this->put($this->updateUrl($this->placement, $record), $this->payload([
            'daily_achievement_category' => AssessmentAchievement::JayyidJiddan->value,
        ]))->assertSessionDoesntHaveErrors();

        $this->assertSame(AssessmentAchievement::JayyidJiddan->value, $record->fresh()->daily_achievement_category);
    }

    public function test_legacy_rasib_record_is_displayed_and_normalized_for_editing(): void
    {
        $record = $this->createRecord($this->placement, $this->teacher, [
            'daily_achievement_category' => 'راسب',
        ]);

        $this->actingAs($this->teacher->user)
            ->get($this->detailUrl())
            ->assertOk()
            ->assertSeeText(AssessmentAchievement::Naqish->arabic())
            ->assertSee(
                'data-daily-achievement-category="'.AssessmentAchievement::Naqish->value.'"',
                false,
            );

        $this->put($this->updateUrl($this->placement, $record), $this->payload([
            'daily_achievement_category' => AssessmentAchievement::Naqish->value,
        ]))->assertSessionDoesntHaveErrors();

        $this->assertSame(AssessmentAchievement::Naqish->value, $record->fresh()->daily_achievement_category);
    }

    public function test_required_fields_are_validated(): void
    {
        $this->actingAs($this->teacher->user)
            ->from($this->detailUrl())
            ->post($this->storeUrl(), [
                '_form_mode' => 'create',
                'assessment_date' => '',
                'juz' => '',
                'surah_or_description' => '',
                'daily_achievement_category' => '',
            ])
            ->assertRedirect($this->detailUrl())
            ->assertSessionHasErrors([
                'assessment_date',
                'juz',
                'surah_or_description',
                'daily_achievement_category',
            ]);
    }

    public function test_achievement_input_is_preserved_after_validation_error(): void
    {
        $this->actingAs($this->teacher->user)
            ->from($this->detailUrl())
            ->post($this->storeUrl(), $this->payload([
                'juz' => '',
                'daily_achievement_category' => AssessmentAchievement::Naqish->value,
            ]))
            ->assertSessionHasErrors(['juz'])
            ->assertSessionHasInput(
                'daily_achievement_category',
                AssessmentAchievement::Naqish->value,
            );
    }

    public function test_history_is_ordered_by_latest_date_then_latest_creation(): void
    {
        $this->createRecord($this->placement, $this->teacher, [
            'assessment_date' => '2026-07-18',
            'created_at' => '2026-07-20 10:00:00',
            'juz' => 'Juz Tanggal Lama',
        ]);
        $this->createRecord($this->placement, $this->teacher, [
            'assessment_date' => '2026-07-19',
            'created_at' => '2026-07-19 08:00:00',
            'juz' => 'Juz Hari Sama Lama',
        ]);
        $this->createRecord($this->placement, $this->teacher, [
            'assessment_date' => '2026-07-19',
            'created_at' => '2026-07-19 09:00:00',
            'juz' => 'Juz Hari Sama Baru',
        ]);

        $this->actingAs($this->teacher->user)
            ->get($this->detailUrl())
            ->assertOk()
            ->assertSeeInOrder([
                'Juz Hari Sama Baru',
                'Juz Hari Sama Lama',
                'Juz Tanggal Lama',
            ])
            ->assertDontSeeText('Materi aktif')
            ->assertDontSeeText('Guru Pencatat')
            ->assertSee('class="detail-field"', false)
            ->assertSee('class="arabic-value', false)
            ->assertDontSeeText('Belum ada prestasi harian.');
    }

    public function test_teacher_can_edit_authorized_record_without_changing_recorder(): void
    {
        $record = $this->createRecord($this->placement, $this->teacher);

        $this->actingAs($this->teacher->user)
            ->put($this->updateUrl($this->placement, $record), $this->payload([
                'juz' => 'Juz Diperbarui',
                'daily_achievement_category' => AssessmentAchievement::Mumtaz->value,
                'teacher_id' => $this->otherTeacher->id,
            ]))
            ->assertRedirect($this->detailUrl(['tab' => 'daily']))
            ->assertSessionHas('success');

        $record->refresh();
        $this->assertSame('Juz Diperbarui', $record->juz);
        $this->assertSame(AssessmentAchievement::Mumtaz->value, $record->daily_achievement_category);
        $this->assertNull($record->daily_score);
        $this->assertSame($this->teacher->id, $record->teacher_id);
    }

    public function test_teacher_cannot_edit_record_from_another_placement(): void
    {
        $record = $this->createRecord($this->otherPlacement, $this->otherTeacher);

        $this->actingAs($this->teacher->user)
            ->put($this->updateUrl($this->placement, $record), $this->payload())
            ->assertNotFound();

        $this->assertDatabaseHas('tahfidz_progress_records', [
            'id' => $record->id,
            'student_placement_id' => $this->otherPlacement->id,
        ]);
    }

    public function test_teacher_can_delete_authorized_record(): void
    {
        $record = $this->createRecord($this->placement, $this->teacher);

        $this->actingAs($this->teacher->user)
            ->delete($this->destroyUrl($this->placement, $record))
            ->assertRedirect($this->detailUrl(['tab' => 'daily']))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('tahfidz_progress_records', ['id' => $record->id]);
    }

    public function test_teacher_cannot_delete_record_from_another_placement(): void
    {
        $record = $this->createRecord($this->otherPlacement, $this->otherTeacher);

        $this->actingAs($this->teacher->user)
            ->delete($this->destroyUrl($this->placement, $record))
            ->assertNotFound();

        $this->assertDatabaseHas('tahfidz_progress_records', ['id' => $record->id]);
    }

    public function test_admin_and_student_are_denied_from_tahfidz_progress_routes(): void
    {
        $record = $this->createRecord($this->placement, $this->teacher);

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->postJson($this->storeUrl(), $this->payload())
            ->assertForbidden();

        $this->actingAs(User::factory()->create(['role' => 'student']))
            ->putJson($this->updateUrl($this->placement, $record), $this->payload())
            ->assertForbidden();

        $this->deleteJson($this->destroyUrl($this->placement, $record))
            ->assertForbidden();
    }

    public function test_tilawah_and_final_assessment_remain_available(): void
    {
        $this->actingAs($this->teacher->user)
            ->get($this->detailUrl([], 'tilawah'))
            ->assertOk()
            ->assertSeeText('Penilaian Akhir')
            ->assertSeeText('Belum ada data perkembangan.')
            ->assertSeeText('Penilaian akhir dapat diisi setelah data perkembangan ditambahkan.')
            ->assertDontSee('id="tahfidz-modal"', false);

        $this->assertDatabaseCount('tilawah_progress_records', 0);
    }

    private function createTeacher(string $name, string $employeeNumber): Teacher
    {
        $user = User::factory()->create([
            'name' => $name,
            'role' => 'guru',
        ]);

        return Teacher::create([
            'user_id' => $user->id,
            'employee_number' => $employeeNumber,
            'position' => 'Guru Tahfidz',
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
        $studentUser = User::factory()->create([
            'name' => $studentName,
            'role' => 'student',
        ]);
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

    private function createRecord(
        StudentPlacement $placement,
        Teacher $teacher,
        array $overrides = [],
    ): TahfidzProgressRecord {
        return TahfidzProgressRecord::create(array_merge([
            'student_placement_id' => $placement->id,
            'teacher_id' => $teacher->id,
            'assessment_date' => '2026-07-19',
            'juz' => 'Juz 30',
            'surah_or_description' => 'An-Naba ayat 1-20',
            'daily_achievement_category' => AssessmentAchievement::JayyidJiddan->value,
        ], $overrides));
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            '_form_mode' => 'create',
            'assessment_date' => '2026-07-19',
            'juz' => 'Juz 30',
            'surah_or_description' => 'An-Naba ayat 1-20',
            'daily_achievement_category' => AssessmentAchievement::JayyidJiddan->value,
        ], $overrides);
    }

    private function detailUrl(array $query = [], string $material = 'tahfidz'): string
    {
        return route('guru.assessments.students.show', array_merge([
            'material' => $material,
            'studentPlacement' => $this->placement->id,
        ], $query));
    }

    private function storeUrl(): string
    {
        return route('guru.assessments.tahfidz-progress.store', [
            'studentPlacement' => $this->placement->id,
        ]);
    }

    private function updateUrl(
        StudentPlacement $placement,
        TahfidzProgressRecord $record,
    ): string {
        return route('guru.assessments.tahfidz-progress.update', [
            'studentPlacement' => $placement->id,
            'tahfidzProgressRecord' => $record->id,
        ]);
    }

    private function destroyUrl(
        StudentPlacement $placement,
        TahfidzProgressRecord $record,
    ): string {
        return route('guru.assessments.tahfidz-progress.destroy', [
            'studentPlacement' => $placement->id,
            'tahfidzProgressRecord' => $record->id,
        ]);
    }
}
