<?php

namespace Tests\Feature;

use App\Enums\AssessmentAchievement;
use App\Models\AcademicPeriod;
use App\Models\ClassAssignment;
use App\Models\Student;
use App\Models\StudentPlacement;
use App\Models\Teacher;
use App\Models\TilawahProgressRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuruTilawahProgressCrudTest extends TestCase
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
        $this->teacher = $this->createTeacher('Guru Tilawah', 'G-TILAWAH-001');
        $this->otherTeacher = $this->createTeacher('Guru Lain', 'G-TILAWAH-002');
        $this->placement = $this->createPlacement($this->teacher, 'VII-A', 'Aisyah', 'NIS-001');
        $this->otherPlacement = $this->createPlacement($this->otherTeacher, 'VIII-B', 'Bilal', 'NIS-002');
    }

    public function test_authorized_teacher_can_open_tilawah_create_popup(): void
    {
        $this->actingAs($this->teacher->user)
            ->get($this->detailUrl())
            ->assertOk()
            ->assertSee('id="tilawah-modal"', false)
            ->assertSee('data-open-tilawah-create', false)
            ->assertSeeText('Tambah Prestasi Tilawah')
            ->assertSeeText('Identitas Catatan')
            ->assertSeeText('Kelancaran')
            ->assertSeeText('Tajwid')
            ->assertSeeText('Makhraj')
            ->assertSeeText('Contoh: Juz 3')
            ->assertSeeText('Contoh: Al-Baqarah ayat 1–10')
            ->assertSee('data-label-helper', false)
            ->assertSee('data-helper-text', false)
            ->assertDontSee('placeholder="Contoh:', false)
            ->assertSeeText('جيد جدا — Jayyid Jiddan: Nilai baik sekali, biasanya 80–89. Hafalan lancar dengan sedikit kesalahan.')
            ->assertDontSee('type="number"', false);
    }

    public function test_teacher_can_store_tilawah_progress_and_teacher_id_cannot_be_spoofed(): void
    {
        $response = $this->actingAs($this->teacher->user)
            ->post($this->storeUrl(), $this->payload([
                'teacher_id' => $this->otherTeacher->id,
                'student_id' => $this->otherPlacement->student_id,
            ]));

        $response->assertRedirect($this->detailUrl(['tab' => 'daily']))
            ->assertSessionHas('success');

        $record = TilawahProgressRecord::sole();
        $this->assertSame($this->placement->id, $record->student_placement_id);
        $this->assertSame($this->teacher->id, $record->teacher_id);
    }

    public function test_second_input_creates_new_record_without_overwriting_first(): void
    {
        $this->actingAs($this->teacher->user)
            ->post($this->storeUrl(), $this->payload(['juz' => 'Juz Pertama']))
            ->assertRedirect();
        $first = TilawahProgressRecord::sole();

        $this->post($this->storeUrl(), $this->payload(['juz' => 'Juz Kedua']))
            ->assertRedirect();

        $this->assertDatabaseCount('tilawah_progress_records', 2);
        $this->assertSame('Juz Pertama', $first->fresh()->juz);
        $this->assertDatabaseHas('tilawah_progress_records', ['juz' => 'Juz Kedua']);
    }

    public function test_all_achievement_categories_must_use_supported_codes(): void
    {
        $this->actingAs($this->teacher->user);

        foreach (['fluency_achievement_category', 'tajwid_achievement_category', 'makhraj_achievement_category'] as $field) {
            $this->from($this->detailUrl())
                ->post($this->storeUrl(), $this->payload([$field => 'unknown']))
                ->assertRedirect($this->detailUrl())
                ->assertSessionHasErrors([$field]);
        }

        $this->assertDatabaseCount('tilawah_progress_records', 0);
    }

    public function test_all_arabic_achievement_values_are_valid_and_stored_unchanged(): void
    {
        $this->actingAs($this->teacher->user);

        foreach (AssessmentAchievement::cases() as $index => $achievement) {
            $this->post($this->storeUrl(), $this->payload([
                'juz' => 'Juz '.($index + 1),
                'fluency_achievement_category' => $achievement->value,
                'tajwid_achievement_category' => $achievement->value,
                'makhraj_achievement_category' => $achievement->value,
            ]))->assertSessionDoesntHaveErrors();

            $this->assertDatabaseHas('tilawah_progress_records', [
                'juz' => 'Juz '.($index + 1),
                'fluency_achievement_category' => $achievement->value,
                'tajwid_achievement_category' => $achievement->value,
                'makhraj_achievement_category' => $achievement->value,
            ]);
        }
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
                'fluency_achievement_category' => '',
                'tajwid_achievement_category' => '',
                'makhraj_achievement_category' => '',
            ])
            ->assertRedirect($this->detailUrl())
            ->assertSessionHasErrors([
                'assessment_date',
                'juz',
                'surah_or_description',
                'fluency_achievement_category',
                'tajwid_achievement_category',
                'makhraj_achievement_category',
            ]);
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
                'fluency_achievement_category' => AssessmentAchievement::Mumtaz->value,
                'tajwid_achievement_category' => AssessmentAchievement::JayyidJiddan->value,
                'makhraj_achievement_category' => AssessmentAchievement::Jayyid->value,
                'teacher_id' => $this->otherTeacher->id,
            ]))
            ->assertRedirect($this->detailUrl(['tab' => 'daily']))
            ->assertSessionHas('success');

        $record->refresh();
        $this->assertSame('Juz Diperbarui', $record->juz);
        $this->assertSame(AssessmentAchievement::Mumtaz->value, $record->fluency_achievement_category);
        $this->assertSame(AssessmentAchievement::JayyidJiddan->value, $record->tajwid_achievement_category);
        $this->assertSame(AssessmentAchievement::Jayyid->value, $record->makhraj_achievement_category);
        $this->assertNull($record->fluency_score);
        $this->assertSame($this->teacher->id, $record->teacher_id);
    }

    public function test_teacher_cannot_edit_record_from_another_placement(): void
    {
        $record = $this->createRecord($this->otherPlacement, $this->otherTeacher);

        $this->actingAs($this->teacher->user)
            ->put($this->updateUrl($this->placement, $record), $this->payload())
            ->assertNotFound();

        $this->assertDatabaseHas('tilawah_progress_records', [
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

        $this->assertDatabaseMissing('tilawah_progress_records', ['id' => $record->id]);
    }

    public function test_teacher_cannot_delete_record_from_another_placement(): void
    {
        $record = $this->createRecord($this->otherPlacement, $this->otherTeacher);

        $this->actingAs($this->teacher->user)
            ->delete($this->destroyUrl($this->placement, $record))
            ->assertNotFound();

        $this->assertDatabaseHas('tilawah_progress_records', ['id' => $record->id]);
    }

    public function test_admin_and_student_are_denied_from_tilawah_progress_routes(): void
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

    public function test_tahfidz_and_final_assessment_remain_available(): void
    {
        $this->actingAs($this->teacher->user)
            ->get($this->detailUrl([], 'tahfidz'))
            ->assertOk()
            ->assertSee('id="tahfidz-modal"', false)
            ->assertDontSee('id="tilawah-modal"', false)
            ->assertSeeText('Penilaian Akhir')
            ->assertSeeText('Belum ada data perkembangan.')
            ->assertSeeText('Penilaian akhir dapat diisi setelah data perkembangan ditambahkan.');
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
            'position' => 'Guru Tilawah',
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
    ): TilawahProgressRecord {
        return TilawahProgressRecord::create(array_merge([
            'student_placement_id' => $placement->id,
            'teacher_id' => $teacher->id,
            'assessment_date' => '2026-07-19',
            'juz' => 'Juz 3',
            'surah_or_description' => 'Al-Baqarah ayat 1-10',
            'fluency_achievement_category' => AssessmentAchievement::Mumtaz->value,
            'tajwid_achievement_category' => AssessmentAchievement::JayyidJiddan->value,
            'makhraj_achievement_category' => AssessmentAchievement::Jayyid->value,
        ], $overrides));
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            '_form_mode' => 'create',
            'assessment_date' => '2026-07-19',
            'juz' => 'Juz 3',
            'surah_or_description' => 'Al-Baqarah ayat 1-10',
            'fluency_achievement_category' => AssessmentAchievement::Mumtaz->value,
            'tajwid_achievement_category' => AssessmentAchievement::JayyidJiddan->value,
            'makhraj_achievement_category' => AssessmentAchievement::Jayyid->value,
        ], $overrides);
    }

    private function detailUrl(array $query = [], string $material = 'tilawah'): string
    {
        return route('guru.assessments.students.show', array_merge([
            'material' => $material,
            'studentPlacement' => $this->placement->id,
        ], $query));
    }

    private function storeUrl(): string
    {
        return route('guru.assessments.tilawah-progress.store', [
            'studentPlacement' => $this->placement->id,
        ]);
    }

    private function updateUrl(
        StudentPlacement $placement,
        TilawahProgressRecord $record,
    ): string {
        return route('guru.assessments.tilawah-progress.update', [
            'studentPlacement' => $placement->id,
            'tilawahProgressRecord' => $record->id,
        ]);
    }

    private function destroyUrl(
        StudentPlacement $placement,
        TilawahProgressRecord $record,
    ): string {
        return route('guru.assessments.tilawah-progress.destroy', [
            'studentPlacement' => $placement->id,
            'tilawahProgressRecord' => $record->id,
        ]);
    }
}
