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

class StudentReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_shows_clear_empty_state_when_no_report_is_available(): void
    {
        $student = $this->createStudent('Siswa Tanpa Rapor', 'NIS-000');

        $this->actingAs($student->user)
            ->get(route('student.dashboard'))
            ->assertOk()
            ->assertSeeText('Jumlah Rapor')
            ->assertSeeText('Belum ada rapor yang tersedia.');
    }

    public function test_dashboard_lists_each_report_separately_with_student_information(): void
    {
        $student = $this->createStudent('Aisyah Multi Placement', 'NIS-001');
        $teacher = $this->createTeacher('Guru Siswa', 'G-001');
        $periodA = $this->createPeriod('2026/2027', 'Ganjil', true);
        $periodB = $this->createPeriod('2025/2026', 'Genap', false);
        $placementA = $this->createPlacement($student, $periodA, 'VII-A');
        $placementB = $this->createPlacement($student, $periodB, 'VI-B');

        $tahfidz = $this->createTahfidzProgress($placementA, $teacher);
        $this->createTahfidzFinal($tahfidz, $placementA, $teacher);
        $tilawahWithFinal = $this->createTilawahProgress($placementA, $teacher);
        $this->createTilawahProgress($placementA, $teacher, [
            'assessment_date' => '2026-07-21',
            'surah_or_description' => 'Kompetensi kedua',
        ]);
        $this->createTilawahFinal($tilawahWithFinal, $placementA, $teacher);

        $response = $this->actingAs($student->user)->get(route('student.dashboard'));

        $response
            ->assertOk()
            ->assertViewIs('student.dashboard')
            ->assertSeeText('Selamat datang, Aisyah Multi Placement')
            ->assertSeeText('Informasi Siswa')
            ->assertSeeText('Aisyah Multi Placement')
            ->assertSeeText('NIS-001')
            ->assertDontSeeText('Email Akun')
            ->assertDontSeeText($student->user->email)
            ->assertSeeText('Jumlah Rapor')
            ->assertSeeText('Daftar Rapor')
            ->assertSeeText('2026/2027')
            ->assertSeeText('Ganjil')
            ->assertSeeText('VII-A')
            ->assertSeeText('2025/2026')
            ->assertSeeText('Genap')
            ->assertSeeText('VI-B')
            ->assertSeeText('Preview')
            ->assertSeeText('Unduh PDF')
            ->assertSee('class="student-topbar', false)
            ->assertSee('md:grid-cols-3', false)
            ->assertSee('class="student-report-table"', false)
            ->assertSee('student-report-action-preview', false)
            ->assertSee('student-report-action-download', false)
            ->assertSee('title="Preview Rapor"', false)
            ->assertSee('title="Unduh PDF"', false)
            ->assertSee('action="'.route('logout').'" method="POST"', false)
            ->assertSee(route('student.raports.preview', ['studentPlacement' => $placementB->id]), false)
            ->assertSee(route('student.raports.download', ['studentPlacement' => $placementA->id]), false);

        $response->assertViewHas('placements', function ($placements) use ($placementA, $placementB): bool {
            return $placements->count() === 2
                && $placements->first()->is($placementA)
                && $placements->last()->is($placementB);
        });
    }

    public function test_report_detail_uses_direct_final_relations_and_does_not_mix_placements(): void
    {
        $student = $this->createStudent('Bilal Detail', 'NIS-002');
        $teacher = $this->createTeacher('Guru Detail', 'G-002');
        $periodA = $this->createPeriod('2026/2027', 'Ganjil', true);
        $periodB = $this->createPeriod('2025/2026', 'Genap', false);
        $placementA = $this->createPlacement($student, $periodA, 'VII-A');
        $placementB = $this->createPlacement($student, $periodB, 'VI-B');

        $linkedTahfidz = $this->createTahfidzProgress($placementA, $teacher, [
            'juz' => 'Juz 30',
            'surah_or_description' => 'An-Naba dari placement A',
            'daily_achievement_category' => AssessmentAchievement::Jayyid->value,
        ]);
        $this->createTahfidzFinal($linkedTahfidz, $placementA, $teacher, [
            'final_achievement_category' => AssessmentAchievement::Mumtaz->value,
        ]);
        $this->createTahfidzProgress($placementA, $teacher, [
            'assessment_date' => '2026-07-21',
            'juz' => 'Juz 29',
            'surah_or_description' => 'Belum memiliki nilai akhir',
            'daily_achievement_category' => AssessmentAchievement::JayyidJiddan->value,
        ]);
        $this->createTahfidzProgress($placementA, $teacher, [
            'category' => TahfidzProgressRecord::CATEGORY_FINAL,
            'surah_or_description' => 'LEGACY TIDAK TAMPIL',
        ]);
        $this->createTilawahProgress($placementA, $teacher, [
            'juz' => 'Juz 2',
            'surah_or_description' => 'Tilawah tanpa akhir',
        ]);
        $this->createTahfidzProgress($placementB, $teacher, [
            'surah_or_description' => 'DATA PLACEMENT B TIDAK TAMPIL',
        ]);

        $response = $this->actingAs($student->user)
            ->get(route('student.raports.show', ['studentPlacement' => $placementA->id]));

        $response
            ->assertOk()
            ->assertViewIs('student.raport-show')
            ->assertSeeText('Detail Rapor Siswa')
            ->assertSeeText('Bilal Detail')
            ->assertSeeText('VII-A')
            ->assertSeeText('Juz 30 (An-Naba dari placement A)')
            ->assertSeeText(AssessmentAchievement::Jayyid->arabic())
            ->assertSeeText(AssessmentAchievement::Mumtaz->arabic())
            ->assertSeeText('Belum memiliki nilai akhir')
            ->assertSeeText('Tilawah tanpa akhir')
            ->assertDontSeeText('LEGACY TIDAK TAMPIL')
            ->assertDontSeeText('DATA PLACEMENT B TIDAK TAMPIL')
            ->assertSee(route('student.raports.preview', ['studentPlacement' => $placementA->id]), false);

        $tahfidzRows = collect($response->viewData('tahfidzGroups'))->pluck('rows')->flatten(1);
        $this->assertSame(AssessmentAchievement::Mumtaz->arabic(), $tahfidzRows[0]['final_achievement']);
        $this->assertSame('-', $tahfidzRows[1]['final_achievement']);
        $this->assertSame('-', $response->viewData('tilawahGroups')[0]['rows'][0]['final_achievement']);
    }

    public function test_student_cannot_access_another_students_placement_and_legacy_route_does_not_choose_ambiguously(): void
    {
        $student = $this->createStudent('Citra Pemilik', 'NIS-003');
        $otherStudent = $this->createStudent('Damar Lain', 'NIS-004');
        $period = $this->createPeriod('2026/2027', 'Ganjil', true);
        $ownedPlacement = $this->createPlacement($student, $period, 'VII-A');
        $this->createPlacement($student, $period, 'VII-B');
        $otherPlacement = $this->createPlacement($otherStudent, $period, 'VII-C');

        $this->actingAs($student->user)
            ->get(route('student.raports.show', ['studentPlacement' => $otherPlacement->id]))
            ->assertNotFound();

        $this->actingAs($student->user)
            ->get(route('student.raports.preview', ['studentPlacement' => $otherPlacement->id]))
            ->assertNotFound();

        $this->actingAs($student->user)
            ->get(route('student.raports.download', ['studentPlacement' => $otherPlacement->id]))
            ->assertNotFound();

        $this->actingAs($student->user)
            ->get(route('student.raport.preview', [
                'year' => '2026-2027',
                'semester' => 'Ganjil',
            ]))
            ->assertRedirect(route('student.dashboard'))
            ->assertSessionHas('error');

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->getJson(route('student.raports.show', ['studentPlacement' => $ownedPlacement->id]))
            ->assertForbidden();

        $this->actingAs(User::factory()->create(['role' => 'guru']))
            ->getJson(route('student.raports.show', ['studentPlacement' => $ownedPlacement->id]))
            ->assertForbidden();
    }

    private function createStudent(string $name, string $nis): Student
    {
        $user = User::factory()->create(['name' => $name, 'role' => 'student']);

        return Student::create([
            'user_id' => $user->id,
            'nis' => $nis,
            'class' => 'KELAS-LAMA',
        ]);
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

    private function createPeriod(string $year, string $semester, bool $active): AcademicPeriod
    {
        return AcademicPeriod::create([
            'academic_year' => $year,
            'semester' => $semester,
            'is_active' => $active,
        ]);
    }

    private function createPlacement(
        Student $student,
        AcademicPeriod $period,
        string $className,
    ): StudentPlacement {
        $class = ClassAssignment::create([
            'academic_period_id' => $period->id,
            'class_name' => $className,
            'homeroom_teacher_id' => null,
        ]);

        return StudentPlacement::create([
            'student_id' => $student->id,
            'academic_period_id' => $period->id,
            'class_assignment_id' => $class->id,
            'class' => $className,
            'academic_year' => $period->academic_year,
            'semester' => $period->semester,
        ]);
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
            'daily_achievement_category' => AssessmentAchievement::JayyidJiddan->value,
        ], $overrides));
    }

    private function createTilawahProgress(
        StudentPlacement $placement,
        Teacher $teacher,
        array $overrides = [],
    ): TilawahProgressRecord {
        return TilawahProgressRecord::create(array_merge([
            'student_placement_id' => $placement->id,
            'teacher_id' => $teacher->id,
            'category' => TilawahProgressRecord::CATEGORY_PROGRESS,
            'assessment_date' => '2026-07-20',
            'juz' => 'Juz 2',
            'surah_or_description' => 'Al-Baqarah',
            'fluency_achievement_category' => AssessmentAchievement::JayyidJiddan->value,
            'tajwid_achievement_category' => AssessmentAchievement::Jayyid->value,
            'makhraj_achievement_category' => AssessmentAchievement::Maqbul->value,
        ], $overrides));
    }

    private function createTahfidzFinal(
        TahfidzProgressRecord $progress,
        StudentPlacement $placement,
        Teacher $teacher,
        array $overrides = [],
    ): TahfidzFinalAssessment {
        return TahfidzFinalAssessment::create(array_merge([
            'tahfidz_progress_record_id' => $progress->id,
            'student_placement_id' => $placement->id,
            'teacher_id' => $teacher->id,
            'final_achievement_category' => AssessmentAchievement::Mumtaz->value,
        ], $overrides));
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
            'fluency_final_achievement_category' => AssessmentAchievement::Mumtaz->value,
            'tajwid_final_achievement_category' => AssessmentAchievement::JayyidJiddan->value,
            'makhraj_final_achievement_category' => AssessmentAchievement::Jayyid->value,
        ]);
    }
}
