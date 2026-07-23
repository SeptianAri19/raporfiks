<?php

namespace Tests\Feature;

use App\Enums\AssessmentAchievement;
use App\Models\AcademicPeriod;
use App\Models\ClassAssignment;
use App\Models\Setting;
use App\Models\Student;
use App\Models\StudentPlacement;
use App\Models\TahfidzFinalAssessment;
use App\Models\TahfidzProgressRecord;
use App\Models\TahfidzScore;
use App\Models\Teacher;
use App\Models\TilawahFinalAssessment;
use App\Models\TilawahProgressRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportRecapTest extends TestCase
{
    use RefreshDatabase;

    private AcademicPeriod $oldPeriod;

    private StudentPlacement $placement;

    private StudentPlacement $otherPlacement;

    private Teacher $teacher;

    private Teacher $otherTeacher;

    protected function setUp(): void
    {
        parent::setUp();

        AcademicPeriod::create([
            'academic_year' => '2026/2027',
            'semester' => 'Ganjil',
            'is_active' => true,
        ]);
        $this->oldPeriod = AcademicPeriod::create([
            'academic_year' => '2024/2025',
            'semester' => 'Genap',
            'is_active' => false,
        ]);
        $this->teacher = $this->createTeacher('Ustaz Ahmad', 'G-101', 'Guru Tahfidz dan Tilawah');
        $this->otherTeacher = $this->createTeacher('Ustaz Lain', 'G-102', 'Guru Tahfidz');
        $homeroom = User::factory()->create(['name' => 'Ustazah Wali', 'role' => 'guru']);

        $class = ClassAssignment::create([
            'academic_period_id' => $this->oldPeriod->id,
            'class_name' => 'VI-B Lama',
            'homeroom_teacher_id' => $homeroom->id,
        ]);
        $otherClass = ClassAssignment::create([
            'academic_period_id' => $this->oldPeriod->id,
            'class_name' => 'VI-C',
            'homeroom_teacher_id' => $this->otherTeacher->user_id,
        ]);

        $this->placement = $this->createPlacement($class, $this->teacher, 'Siti Aminah', 'NIS-OLD-01');
        $this->otherPlacement = $this->createPlacement($otherClass, $this->otherTeacher, 'Siswa Lain', 'NIS-OTHER');
    }

    public function test_recap_uses_placement_identity_and_keeps_four_record_groups_separate(): void
    {
        $dailyOld = $this->createTahfidz([
            'assessment_date' => '2025-01-01',
            'surah_or_description' => 'TAHFIDZ HARIAN PALING LAMA',
        ]);
        $dailySameDateFirst = $this->createTahfidz([
            'assessment_date' => '2025-01-02',
            'surah_or_description' => 'TAHFIDZ HARIAN TANGGAL SAMA PERTAMA',
        ]);
        $dailySameDateSecond = $this->createTahfidz([
            'assessment_date' => '2025-01-02',
            'surah_or_description' => 'TAHFIDZ HARIAN TANGGAL SAMA KEDUA',
        ]);
        $dailySameDateFirst->update(['created_at' => now()->subMinute()]);
        $dailySameDateSecond->update(['created_at' => now()]);

        $tahfidzFinal = $this->createTahfidzFinal($dailyOld, AssessmentAchievement::Mumtaz);
        $tilawahDaily = $this->createTilawah([
            'surah_or_description' => 'TILAWAH HARIAN',
        ]);
        $tilawahFinal = $this->createTilawahFinal($tilawahDaily, AssessmentAchievement::JayyidJiddan);

        $this->createTahfidz([
            'student_placement_id' => $this->otherPlacement->id,
            'teacher_id' => $this->otherTeacher->id,
            'surah_or_description' => 'DATA PLACEMENT LAIN',
        ]);
        TahfidzScore::create([
            'student_id' => $this->placement->student_id,
            'academic_year' => $this->oldPeriod->academic_year,
            'semester' => $this->oldPeriod->semester,
            'month_year' => 'Januari 2025',
            'juz' => 'Juz Lama',
            'surah' => 'DATA LAMA TANPA PLACEMENT',
        ]);
        $this->createTahfidz([
            'category' => TahfidzProgressRecord::CATEGORY_FINAL,
            'surah_or_description' => 'LEGACY FINAL TIDAK TERHUBUNG',
        ]);

        $response = $this->actingAs($this->teacher->user)
            ->get(route('guru.report-recaps.show', ['studentPlacement' => $this->placement->id]));

        $response
            ->assertOk()
            ->assertSeeText('Siti Aminah')
            ->assertSeeText('NIS-OLD-01')
            ->assertSeeText('VI-B Lama')
            ->assertSeeText('2024/2025')
            ->assertSeeText('Genap')
            ->assertSeeText('MATERI TAHFIDZ')
            ->assertSeeText('MATERI TILAWAH')
            ->assertSeeText(AssessmentAchievement::Mumtaz->arabic())
            ->assertSeeText(AssessmentAchievement::JayyidJiddan->arabic())
            ->assertDontSeeText('DATA PLACEMENT LAIN')
            ->assertDontSeeText('DATA LAMA TANPA PLACEMENT')
            ->assertDontSeeText('LEGACY FINAL TIDAK TERHUBUNG')
            ->assertDontSeeText('Cetak PDF');

        /** @var StudentPlacement $viewPlacement */
        $viewPlacement = $response->viewData('placement');

        $this->assertSame(
            [$dailyOld->id, $dailySameDateFirst->id, $dailySameDateSecond->id],
            $viewPlacement->tahfidzProgressRecords->pluck('id')->all(),
        );
        $this->assertSame([$tilawahDaily->id], $viewPlacement->tilawahProgressRecords->pluck('id')->all());
        $this->assertSame($tahfidzFinal->id, $viewPlacement->tahfidzProgressRecords->first()->finalAssessment->id);
        $this->assertSame($tilawahFinal->id, $viewPlacement->tilawahProgressRecords->first()->finalAssessment->id);
    }

    public function test_recap_shows_signatories_from_relations_and_principal_setting(): void
    {
        Setting::create(['key' => 'kepala_sekolah', 'value' => 'Dr. Kepala Madrasah']);

        $this->actingAs($this->teacher->user)
            ->get(route('guru.report-recaps.show', ['studentPlacement' => $this->placement->id]))
            ->assertOk()
            ->assertSeeText('Ustaz Ahmad')
            ->assertSeeText('Guru Tahfidz dan Tilawah')
            ->assertSeeText('Ustazah Wali')
            ->assertSeeText('Wali Kelas')
            ->assertSeeText('Dr. Kepala Madrasah')
            ->assertSeeText('Kepala Madrasah');
    }

    public function test_missing_principal_uses_safe_fallback_and_empty_groups_show_empty_state(): void
    {
        $response = $this->actingAs($this->teacher->user)
            ->get(route('guru.report-recaps.show', ['studentPlacement' => $this->placement->id]));

        $response
            ->assertOk()
            ->assertSeeText('Belum diatur');

        $response
            ->assertSeeText('Belum ada data Tahfidz.')
            ->assertSeeText('Belum ada data Tilawah.');
    }

    public function test_connected_teacher_and_admin_can_open_recap_but_other_teacher_is_forbidden(): void
    {
        $url = route('guru.report-recaps.show', ['studentPlacement' => $this->placement->id]);

        $this->actingAs($this->teacher->user)->get($url)->assertOk();
        $this->actingAs($this->otherTeacher->user)->get($url)->assertForbidden();

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)
            ->get(route('admin.report-recaps.show', ['studentPlacement' => $this->placement->id]))
            ->assertOk()
            ->assertSeeText('Siti Aminah');
    }

    public function test_student_has_no_access_to_report_recap_routes(): void
    {
        $studentUser = User::factory()->create(['role' => 'student']);

        $this->actingAs($studentUser)
            ->getJson(route('guru.report-recaps.show', ['studentPlacement' => $this->placement->id]))
            ->assertForbidden();
        $this->actingAs($studentUser)
            ->getJson(route('admin.report-recaps.show', ['studentPlacement' => $this->placement->id]))
            ->assertForbidden();
    }

    private function createTeacher(string $name, string $employeeNumber, string $position): Teacher
    {
        $user = User::factory()->create(['name' => $name, 'role' => 'guru']);

        return Teacher::create([
            'user_id' => $user->id,
            'employee_number' => $employeeNumber,
            'position' => $position,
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
            'class' => 'KELAS-PADA-DATA-SISWA',
        ]);
        $placement = StudentPlacement::create([
            'student_id' => $student->id,
            'academic_period_id' => $class->academic_period_id,
            'class_assignment_id' => $class->id,
            'class' => $class->class_name,
            'academic_year' => $this->oldPeriod->academic_year,
            'semester' => $this->oldPeriod->semester,
        ]);
        $placement->teachers()->attach($teacher->id);

        return $placement;
    }

    private function createTahfidz(array $overrides = []): TahfidzProgressRecord
    {
        return TahfidzProgressRecord::create(array_merge([
            'student_placement_id' => $this->placement->id,
            'teacher_id' => $this->teacher->id,
            'category' => TahfidzProgressRecord::CATEGORY_PROGRESS,
            'assessment_date' => '2025-01-03',
            'juz' => 'Juz 30',
            'surah_or_description' => 'An-Naba',
            'daily_achievement_category' => AssessmentAchievement::Jayyid->value,
        ], $overrides));
    }

    private function createTilawah(array $overrides = []): TilawahProgressRecord
    {
        return TilawahProgressRecord::create(array_merge([
            'student_placement_id' => $this->placement->id,
            'teacher_id' => $this->teacher->id,
            'category' => TilawahProgressRecord::CATEGORY_PROGRESS,
            'assessment_date' => '2025-01-04',
            'juz' => 'Juz 2',
            'surah_or_description' => 'Al-Baqarah',
            'fluency_achievement_category' => AssessmentAchievement::Mumtaz->value,
            'tajwid_achievement_category' => AssessmentAchievement::JayyidJiddan->value,
            'makhraj_achievement_category' => AssessmentAchievement::Jayyid->value,
        ], $overrides));
    }

    private function createTahfidzFinal(
        TahfidzProgressRecord $progress,
        AssessmentAchievement $achievement,
    ): TahfidzFinalAssessment {
        return TahfidzFinalAssessment::create([
            'tahfidz_progress_record_id' => $progress->id,
            'student_placement_id' => $progress->student_placement_id,
            'teacher_id' => $progress->teacher_id,
            'final_achievement_category' => $achievement->value,
        ]);
    }

    private function createTilawahFinal(
        TilawahProgressRecord $progress,
        AssessmentAchievement $achievement,
    ): TilawahFinalAssessment {
        return TilawahFinalAssessment::create([
            'tilawah_progress_record_id' => $progress->id,
            'student_placement_id' => $progress->student_placement_id,
            'teacher_id' => $progress->teacher_id,
            'fluency_final_achievement_category' => $achievement->value,
            'tajwid_final_achievement_category' => $achievement->value,
            'makhraj_final_achievement_category' => $achievement->value,
        ]);
    }
}
