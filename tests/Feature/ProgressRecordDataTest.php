<?php

namespace Tests\Feature;

use App\Enums\AssessmentAchievement;
use App\Models\AcademicPeriod;
use App\Models\ClassAssignment;
use App\Models\Student;
use App\Models\StudentPlacement;
use App\Models\TahfidzProgressRecord;
use App\Models\Teacher;
use App\Models\TilawahProgressRecord;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ProgressRecordDataTest extends TestCase
{
    use RefreshDatabase;

    private StudentPlacement $placement;

    private Teacher $teacher;

    protected function setUp(): void
    {
        parent::setUp();

        $this->teacher = $this->createTeacher();
        $period = AcademicPeriod::create([
            'academic_year' => '2026/2027',
            'semester' => 'Ganjil',
            'is_active' => true,
        ]);
        $class = ClassAssignment::create([
            'academic_period_id' => $period->id,
            'class_name' => 'VII-A',
            'homeroom_teacher_id' => $this->teacher->user_id,
        ]);
        $studentUser = User::factory()->create(['role' => 'student']);
        $student = Student::create([
            'user_id' => $studentUser->id,
            'nis' => 'NIS-PROGRESS-001',
            'class' => 'KELAS-LAMA',
        ]);

        $this->placement = StudentPlacement::create([
            'student_id' => $student->id,
            'academic_period_id' => $period->id,
            'class_assignment_id' => $class->id,
            'class' => $class->class_name,
            'academic_year' => $period->academic_year,
            'semester' => $period->semester,
        ]);
        $this->placement->teachers()->attach($this->teacher->id);
    }

    public function test_progress_and_legacy_tables_are_available(): void
    {
        $this->assertTrue(Schema::hasColumns('tahfidz_progress_records', [
            'student_placement_id',
            'teacher_id',
            'assessment_date',
            'juz',
            'surah_or_description',
            'daily_score',
            'daily_achievement',
            'daily_achievement_category',
        ]));
        $this->assertTrue(Schema::hasColumns('tilawah_progress_records', [
            'student_placement_id',
            'teacher_id',
            'assessment_date',
            'juz',
            'surah_or_description',
            'fluency_score',
            'fluency_achievement',
            'tajwid_score',
            'tajwid_achievement',
            'makhraj_score',
            'makhraj_achievement',
            'fluency_achievement_category',
            'tajwid_achievement_category',
            'makhraj_achievement_category',
        ]));

        $this->assertTrue(Schema::hasTable('tahfidz_scores'));
        $this->assertTrue(Schema::hasTable('tilawah_scores'));
        $this->assertTrue(Schema::hasTable('tajwid_scores'));
        $this->assertTrue(Schema::hasColumns('tahfidz_final_assessments', [
            'final_score',
            'final_achievement',
            'final_achievement_category',
        ]));
        $this->assertTrue(Schema::hasColumns('tilawah_final_assessments', [
            'fluency_final_score',
            'fluency_final_achievement',
            'fluency_final_achievement_category',
            'tajwid_final_score',
            'tajwid_final_achievement',
            'tajwid_final_achievement_category',
            'makhraj_final_score',
            'makhraj_final_achievement',
            'makhraj_final_achievement_category',
        ]));
    }

    public function test_achievement_mapping_uses_arabic_values_and_configured_teacher_guides(): void
    {
        $this->assertSame(
            ['ممتاز', 'جيد جدا', 'جيد', 'مقبول', 'ناقص'],
            AssessmentAchievement::values(),
        );
        $this->assertSame('ممتاز', AssessmentAchievement::Mumtaz->arabic());
        $this->assertSame('جيد جدا', AssessmentAchievement::JayyidJiddan->arabic());
        $this->assertSame('جيد', AssessmentAchievement::Jayyid->arabic());
        $this->assertSame('مقبول', AssessmentAchievement::Maqbul->arabic());
        $this->assertSame('ناقص', AssessmentAchievement::Naqish->arabic());
        $this->assertSame('Mumtaz', AssessmentAchievement::Mumtaz->latin());
        $this->assertSame('Jayyid Jiddan', AssessmentAchievement::JayyidJiddan->latin());
        $this->assertSame('Jayyid', AssessmentAchievement::Jayyid->latin());
        $this->assertSame('Maqbul', AssessmentAchievement::Maqbul->latin());
        $this->assertSame('Naqish', AssessmentAchievement::Naqish->latin());
        $this->assertSame(
            'ممتاز — Mumtaz: Nilai tertinggi atau istimewa, biasanya 90–100. Hafalan sangat lancar dan minim kesalahan.',
            AssessmentAchievement::Mumtaz->guide(),
        );
        $this->assertSame(
            'Nilai baik sekali, biasanya 80–89. Hafalan lancar dengan sedikit kesalahan.',
            AssessmentAchievement::JayyidJiddan->description(),
        );
        $this->assertSame(
            'Nilai baik, biasanya 70–79. Hafalan cukup lancar, tetapi masih memerlukan beberapa perbaikan.',
            AssessmentAchievement::Jayyid->description(),
        );
        $this->assertSame(
            'Nilai cukup, biasanya 60–69. Hafalan memenuhi standar minimum, tetapi masih memerlukan banyak perbaikan.',
            AssessmentAchievement::Maqbul->description(),
        );
        $this->assertSame(
            'Nilai belum memenuhi standar, biasanya di bawah 60. Memerlukan bimbingan dan pengulangan hafalan.',
            AssessmentAchievement::Naqish->description(),
        );
    }

    public function test_legacy_conversion_uses_numeric_ranges_but_does_not_guess_free_text(): void
    {
        $this->assertSame(AssessmentAchievement::Mumtaz, AssessmentAchievement::fromLegacy(null, 100));
        $this->assertSame(AssessmentAchievement::Mumtaz, AssessmentAchievement::fromLegacy(null, 90));
        $this->assertSame(AssessmentAchievement::JayyidJiddan, AssessmentAchievement::fromLegacy(null, 89));
        $this->assertSame(AssessmentAchievement::Jayyid, AssessmentAchievement::fromLegacy(null, 70));
        $this->assertSame(AssessmentAchievement::Maqbul, AssessmentAchievement::fromLegacy(null, 0));
        $this->assertSame(
            AssessmentAchievement::JayyidJiddan,
            AssessmentAchievement::fromLegacy('جيد جداً', null),
        );
        $this->assertSame(
            AssessmentAchievement::Jayyid,
            AssessmentAchievement::fromLegacy('jayyid', null),
        );
        $this->assertSame(
            AssessmentAchievement::Naqish,
            AssessmentAchievement::fromLegacy('راسب', null),
        );
        $this->assertSame('جيد جدا', AssessmentAchievement::valueFor('jayyid_jiddan'));
        $this->assertNull(AssessmentAchievement::fromLegacy('Baik sekali', null));
        $this->assertNull(AssessmentAchievement::fromLegacy(null, null));
    }

    public function test_tahfidz_allows_multiple_records_for_same_placement_and_date(): void
    {
        $first = TahfidzProgressRecord::create($this->tahfidzPayload([
            'juz' => 'Juz 1',
        ]));
        $second = TahfidzProgressRecord::create($this->tahfidzPayload([
            'juz' => 'Juz 2',
        ]));

        $this->assertNotSame($first->id, $second->id);
        $this->assertSame(2, TahfidzProgressRecord::whereBelongsTo($this->placement)->count());
    }

    public function test_tilawah_allows_multiple_records_for_same_placement_and_date(): void
    {
        $first = TilawahProgressRecord::create($this->tilawahPayload([
            'juz' => 'Juz 3',
        ]));
        $second = TilawahProgressRecord::create($this->tilawahPayload([
            'juz' => 'Juz 4',
        ]));

        $this->assertNotSame($first->id, $second->id);
        $this->assertSame(2, TilawahProgressRecord::whereBelongsTo($this->placement)->count());
    }

    public function test_student_placement_and_recording_teacher_relations_work(): void
    {
        $tahfidz = TahfidzProgressRecord::create($this->tahfidzPayload());
        $tilawah = TilawahProgressRecord::create($this->tilawahPayload());

        $this->assertTrue($tahfidz->studentPlacement->is($this->placement));
        $this->assertTrue($tilawah->studentPlacement->is($this->placement));
        $this->assertTrue($tahfidz->teacher->is($this->teacher));
        $this->assertTrue($tilawah->teacher->is($this->teacher));
        $this->assertTrue($this->placement->tahfidzProgressRecords->first()->is($tahfidz));
        $this->assertTrue($this->placement->tilawahProgressRecords->first()->is($tilawah));
        $this->assertTrue($this->teacher->tahfidzProgressRecords->first()->is($tahfidz));
        $this->assertTrue($this->teacher->tilawahProgressRecords->first()->is($tilawah));
    }

    public function test_assessment_date_and_achievement_categories_are_available(): void
    {
        $tahfidz = TahfidzProgressRecord::create($this->tahfidzPayload());
        $tilawah = TilawahProgressRecord::create($this->tilawahPayload());

        $this->assertInstanceOf(CarbonInterface::class, $tahfidz->assessment_date);
        $this->assertInstanceOf(CarbonInterface::class, $tilawah->assessment_date);
        $this->assertSame('2026-07-19', $tahfidz->assessment_date->toDateString());
        $this->assertSame(AssessmentAchievement::Mumtaz->value, $tahfidz->daily_achievement_category);
        $this->assertSame(AssessmentAchievement::Mumtaz->arabic(), $tahfidz->daily_achievement_arabic);
        $this->assertSame(AssessmentAchievement::JayyidJiddan->value, $tilawah->fluency_achievement_category);
        $this->assertSame(AssessmentAchievement::Jayyid->value, $tilawah->tajwid_achievement_category);
        $this->assertSame(AssessmentAchievement::Maqbul->value, $tilawah->makhraj_achievement_category);
    }

    public function test_placement_with_progress_history_cannot_be_deleted(): void
    {
        $record = TahfidzProgressRecord::create($this->tahfidzPayload());

        try {
            $this->placement->delete();
            $this->fail('Placement dengan histori seharusnya tidak dapat dihapus.');
        } catch (QueryException) {
            $this->assertDatabaseHas('student_placements', ['id' => $this->placement->id]);
            $this->assertDatabaseHas('tahfidz_progress_records', ['id' => $record->id]);
        }
    }

    public function test_user_for_recording_teacher_cannot_be_deleted_while_history_exists(): void
    {
        $record = TilawahProgressRecord::create($this->tilawahPayload());
        $teacherUser = $this->teacher->user;

        try {
            $teacherUser->delete();
            $this->fail('User guru pencatat dengan histori seharusnya tidak dapat dihapus.');
        } catch (QueryException) {
            $this->assertDatabaseHas('users', ['id' => $teacherUser->id]);
            $this->assertDatabaseHas('teachers', ['id' => $this->teacher->id]);
            $this->assertDatabaseHas('tilawah_progress_records', ['id' => $record->id]);
        }
    }

    private function createTeacher(): Teacher
    {
        $user = User::factory()->create([
            'name' => 'Guru Pencatat',
            'role' => 'guru',
        ]);

        return Teacher::create([
            'user_id' => $user->id,
            'employee_number' => 'G-PROGRESS-001',
            'position' => 'Guru Tahfidz',
        ]);
    }

    private function tahfidzPayload(array $overrides = []): array
    {
        return array_merge([
            'student_placement_id' => $this->placement->id,
            'teacher_id' => $this->teacher->id,
            'assessment_date' => '2026-07-19',
            'juz' => 'Juz 1',
            'surah_or_description' => 'Al-Fatihah',
            'daily_achievement_category' => AssessmentAchievement::Mumtaz->value,
        ], $overrides);
    }

    private function tilawahPayload(array $overrides = []): array
    {
        return array_merge([
            'student_placement_id' => $this->placement->id,
            'teacher_id' => $this->teacher->id,
            'assessment_date' => '2026-07-19',
            'juz' => 'Juz 1',
            'surah_or_description' => 'Al-Baqarah 1-5',
            'fluency_achievement_category' => AssessmentAchievement::JayyidJiddan->value,
            'tajwid_achievement_category' => AssessmentAchievement::Jayyid->value,
            'makhraj_achievement_category' => AssessmentAchievement::Maqbul->value,
        ], $overrides);
    }
}
