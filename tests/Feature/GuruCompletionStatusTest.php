<?php

namespace Tests\Feature;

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

class GuruCompletionStatusTest extends TestCase
{
    use RefreshDatabase;

    private AcademicPeriod $period;

    private Teacher $teacher;

    private ClassAssignment $class;

    private ClassAssignment $secondClass;

    private StudentPlacement $notStarted;

    private StudentPlacement $inProgress;

    private StudentPlacement $complete;

    private StudentPlacement $secondClassPlacement;

    protected function setUp(): void
    {
        parent::setUp();

        $this->period = AcademicPeriod::create([
            'academic_year' => '2026/2027',
            'semester' => 'Ganjil',
            'is_active' => true,
        ]);
        $this->teacher = $this->createTeacher('Guru Kelengkapan', 'G-001');
        $this->class = $this->createClass('VII-A', $this->teacher);
        $this->secondClass = $this->createClass('VII-B', $this->teacher);

        $this->notStarted = $this->createPlacement($this->class, $this->teacher, 'Aisyah Belum', 'NIS-001');
        $this->inProgress = $this->createPlacement($this->class, $this->teacher, 'Bilal Proses', 'NIS-002');
        $this->complete = $this->createPlacement($this->class, $this->teacher, 'Citra Selesai', 'NIS-003');
        $this->secondClassPlacement = $this->createPlacement($this->secondClass, $this->teacher, 'Damar Kelas B', 'NIS-004');

        $this->createTahfidzProgress($this->notStarted, $this->teacher, [
            'category' => TahfidzProgressRecord::CATEGORY_FINAL,
        ]);
        $partiallyCompletedTahfidz = $this->createTahfidzProgress($this->inProgress, $this->teacher);
        $this->createTahfidzProgress($this->inProgress, $this->teacher, [
            'assessment_date' => '2026-07-21',
            'surah_or_description' => 'An-Naziat',
        ]);
        $this->createTahfidzFinal($partiallyCompletedTahfidz, $this->inProgress, $this->teacher);

        $completeTahfidz = $this->createTahfidzProgress($this->complete, $this->teacher);
        $completeTilawah = $this->createTilawahProgress($this->complete, $this->teacher);
        $this->createTahfidzFinal($completeTahfidz, $this->complete, $this->teacher);
        $this->createTilawahFinal($completeTilawah, $this->complete, $this->teacher);
    }

    public function test_page_calculates_material_and_overall_status_from_progress_relations(): void
    {
        $otherTeacher = $this->createTeacher('Guru Lain', 'G-002');
        $otherClass = $this->createClass('VIII-A', $otherTeacher);
        $otherPlacement = $this->createPlacement($otherClass, $otherTeacher, 'Siswa Guru Lain', 'NIS-999');
        $this->createTahfidzProgress($otherPlacement, $otherTeacher);

        $response = $this->actingAs($this->teacher->user)
            ->get(route('guru.completion-status.index', [
                'class_assignment_id' => $this->class->id,
            ]));

        $response
            ->assertOk()
            ->assertViewIs('guru.completion-status.index')
            ->assertSeeText('Status Kelengkapan Prestasi')
            ->assertSeeText('Aisyah Belum')
            ->assertSeeText('Bilal Proses')
            ->assertSeeText('Citra Selesai')
            ->assertDontSeeText('Siswa Guru Lain')
            ->assertSeeText('Lanjut Input Prestasi')
            ->assertSeeText('Lihat Rekap')
            ->assertSeeText('Preview Rapor')
            ->assertSee(route('guru.assessments.students.show', [
                'material' => 'tahfidz',
                'studentPlacement' => $this->inProgress->id,
            ]), false)
            ->assertSee(route('guru.report-recaps.show', [
                'studentPlacement' => $this->notStarted->id,
            ]), false);

        $response->assertViewHas('placements', function ($placements): bool {
            $placements = $placements->keyBy(fn (StudentPlacement $placement): string => $placement->student->nis);

            return $placements->count() === 3
                && $placements['NIS-001']->tahfidz_status === 'belum_mulai'
                && $placements['NIS-001']->tilawah_status === 'belum_mulai'
                && $placements['NIS-001']->overall_status === 'belum_mulai'
                && $placements['NIS-002']->tahfidz_status === 'proses'
                && $placements['NIS-002']->tilawah_status === 'belum_mulai'
                && $placements['NIS-002']->overall_status === 'proses'
                && $placements['NIS-003']->tahfidz_status === 'selesai'
                && $placements['NIS-003']->tilawah_status === 'selesai'
                && $placements['NIS-003']->overall_status === 'selesai'
                && $placements->every(fn (StudentPlacement $placement): bool => $placement->relationLoaded('student')
                    && $placement->student->relationLoaded('user')
                    && $placement->relationLoaded('academicPeriod')
                    && $placement->relationLoaded('classAssignment'));
        });

        $this->assertSame(1, substr_count(
            $response->getContent(),
            route('guru.report-recaps.preview', ['studentPlacement' => $this->complete->id]),
        ));
        $this->assertSame(0, substr_count(
            $response->getContent(),
            route('guru.report-recaps.preview', ['studentPlacement' => $this->inProgress->id]),
        ));
    }

    public function test_status_class_and_student_search_filters_are_applied(): void
    {
        $this->actingAs($this->teacher->user)
            ->get(route('guru.completion-status.index', [
                'class_assignment_id' => $this->class->id,
                'status' => 'selesai',
            ]))
            ->assertOk()
            ->assertSeeText('Citra Selesai')
            ->assertDontSeeText('Aisyah Belum')
            ->assertDontSeeText('Bilal Proses');

        $this->actingAs($this->teacher->user)
            ->get(route('guru.completion-status.index', [
                'class_assignment_id' => $this->class->id,
                'search' => 'NIS-002',
            ]))
            ->assertOk()
            ->assertSeeText('Bilal Proses')
            ->assertDontSeeText('Aisyah Belum')
            ->assertDontSeeText('Citra Selesai');

        $this->actingAs($this->teacher->user)
            ->get(route('guru.completion-status.index', [
                'academic_year' => '2026/2027',
                'semester' => 'Ganjil',
                'class_assignment_id' => $this->secondClass->id,
            ]))
            ->assertOk()
            ->assertSeeText('Damar Kelas B')
            ->assertDontSeeText('Aisyah Belum');
    }

    public function test_non_guru_roles_cannot_open_completion_status_page(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->getJson(route('guru.completion-status.index'))
            ->assertForbidden();

        $this->actingAs(User::factory()->create(['role' => 'student']))
            ->getJson(route('guru.completion-status.index'))
            ->assertForbidden();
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

    private function createClass(string $name, Teacher $homeroom): ClassAssignment
    {
        return ClassAssignment::create([
            'academic_period_id' => $this->period->id,
            'class_name' => $name,
            'homeroom_teacher_id' => $homeroom->user_id,
        ]);
    }

    private function createPlacement(
        ClassAssignment $class,
        Teacher $teacher,
        string $studentName,
        string $nis,
    ): StudentPlacement {
        $studentUser = User::factory()->create(['name' => $studentName, 'role' => 'student']);
        $student = Student::create([
            'user_id' => $studentUser->id,
            'nis' => $nis,
            'class' => $class->class_name,
        ]);
        $placement = StudentPlacement::create([
            'student_id' => $student->id,
            'academic_period_id' => $this->period->id,
            'class_assignment_id' => $class->id,
            'class' => $class->class_name,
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
        return TahfidzProgressRecord::create(array_merge([
            'student_placement_id' => $placement->id,
            'teacher_id' => $teacher->id,
            'category' => TahfidzProgressRecord::CATEGORY_PROGRESS,
            'assessment_date' => '2026-07-20',
            'juz' => 'Juz 30',
            'surah_or_description' => 'An-Naba',
            'daily_achievement_category' => 'jayyid_jiddan',
        ], $overrides));
    }

    private function createTilawahProgress(
        StudentPlacement $placement,
        Teacher $teacher,
    ): TilawahProgressRecord {
        return TilawahProgressRecord::create([
            'student_placement_id' => $placement->id,
            'teacher_id' => $teacher->id,
            'category' => TilawahProgressRecord::CATEGORY_PROGRESS,
            'assessment_date' => '2026-07-20',
            'juz' => 'Juz 2',
            'surah_or_description' => 'Al-Baqarah',
            'fluency_achievement_category' => 'jayyid_jiddan',
            'tajwid_achievement_category' => 'jayyid_jiddan',
            'makhraj_achievement_category' => 'jayyid_jiddan',
        ]);
    }

    private function createTahfidzFinal(
        TahfidzProgressRecord $progress,
        StudentPlacement $placement,
        Teacher $teacher,
    ): TahfidzFinalAssessment {
        return TahfidzFinalAssessment::create([
            'tahfidz_progress_record_id' => $progress->id,
            'student_placement_id' => $placement->id,
            'teacher_id' => $teacher->id,
            'final_achievement_category' => 'mumtaz',
        ]);
    }

    private function createTilawahFinal(
        TilawahProgressRecord $progress,
        StudentPlacement $placement,
        Teacher $teacher,
    ): TilawahFinalAssessment {
        return TilawahFinalAssessment::create([
            'tilawah_progress_record_id' => $progress->id,
            'student_placement_id' => $placement->id,
            'teacher_id' => $teacher->id,
            'fluency_final_achievement_category' => 'mumtaz',
            'tajwid_final_achievement_category' => 'jayyid_jiddan',
            'makhraj_final_achievement_category' => 'jayyid_jiddan',
        ]);
    }
}
