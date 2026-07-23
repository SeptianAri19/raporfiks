<?php

namespace Tests\Feature;

use App\Models\AcademicPeriod;
use App\Models\ClassAssignment;
use App\Models\Student;
use App\Models\StudentPlacement;
use App\Models\TahfidzScore;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuruAssessmentFlowTest extends TestCase
{
    use RefreshDatabase;

    private AcademicPeriod $activePeriod;

    private Teacher $teacher;

    private Teacher $otherTeacher;

    private ClassAssignment $class;

    private ClassAssignment $otherClass;

    private StudentPlacement $placement;

    private StudentPlacement $secondPlacement;

    private StudentPlacement $otherPlacement;

    protected function setUp(): void
    {
        parent::setUp();

        $this->activePeriod = AcademicPeriod::create([
            'academic_year' => '2026/2027',
            'semester' => 'Ganjil',
            'is_active' => true,
        ]);
        $this->teacher = $this->createTeacher('Guru Satu', 'G-001');
        $this->otherTeacher = $this->createTeacher('Guru Lain', 'G-002');
        $this->class = $this->createClass($this->activePeriod, 'VII-A', $this->teacher);
        $this->otherClass = $this->createClass($this->activePeriod, 'VIII-B', $this->otherTeacher);

        $this->placement = $this->createPlacement(
            $this->createStudent('Aisyah Karim', 'NIS-001'),
            $this->class,
            $this->teacher,
        );
        $this->secondPlacement = $this->createPlacement(
            $this->createStudent('Bilal Ramadhan', 'NIS-777'),
            $this->class,
            $this->teacher,
        );
        $this->otherPlacement = $this->createPlacement(
            $this->createStudent('Siswa Guru Lain', 'NIS-999'),
            $this->otherClass,
            $this->otherTeacher,
        );
    }

    public function test_guru_can_open_material_selection_and_see_active_period_and_cards(): void
    {
        $this->actingAs($this->teacher->user)
            ->get(route('guru.assessments.materials'))
            ->assertOk()
            ->assertSeeText('Pilih Materi')
            ->assertSeeText('2026/2027')
            ->assertSeeText('Ganjil')
            ->assertSeeText('Materi Tahfidz')
            ->assertSeeText('Catatan hafalan')
            ->assertSeeText('Materi Tilawah')
            ->assertSeeText('Catatan kelancaran, tajwid, makhroj');
    }

    public function test_admin_and_student_are_denied_from_guru_assessment_routes(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->getJson(route('guru.assessments.materials'))
            ->assertForbidden();

        $this->actingAs(User::factory()->create(['role' => 'student']))
            ->getJson(route('guru.assessments.students', ['material' => 'tahfidz']))
            ->assertForbidden();
    }

    public function test_guru_only_sees_classes_and_students_from_own_active_placements(): void
    {
        $inactivePeriod = AcademicPeriod::create([
            'academic_year' => '2025/2026',
            'semester' => 'Genap',
            'is_active' => false,
        ]);
        $inactiveClass = $this->createClass($inactivePeriod, 'IX-C', $this->teacher);
        $this->createPlacement(
            $this->createStudent('Siswa Periode Lama', 'NIS-OLD'),
            $inactiveClass,
            $this->teacher,
        );

        $this->actingAs($this->teacher->user)
            ->get(route('guru.assessments.students', ['material' => 'tahfidz']))
            ->assertOk()
            ->assertSeeText('VII-A')
            ->assertDontSeeText('VIII-B')
            ->assertDontSeeText('IX-C')
            ->assertSeeText('Aisyah Karim')
            ->assertSeeText('Bilal Ramadhan')
            ->assertDontSeeText('Siswa Guru Lain')
            ->assertDontSeeText('Siswa Periode Lama');
    }

    public function test_search_finds_student_by_name(): void
    {
        $this->actingAs($this->teacher->user)
            ->get(route('guru.assessments.students', [
                'material' => 'tilawah',
                'class_assignment_id' => $this->class->id,
                'search' => 'Aisyah',
            ]))
            ->assertOk()
            ->assertSeeText('Aisyah Karim')
            ->assertDontSeeText('Bilal Ramadhan');
    }

    public function test_search_finds_student_by_nis(): void
    {
        $this->actingAs($this->teacher->user)
            ->get(route('guru.assessments.students', [
                'material' => 'tahfidz',
                'class_assignment_id' => $this->class->id,
                'search' => 'NIS-777',
            ]))
            ->assertOk()
            ->assertSeeText('Bilal Ramadhan')
            ->assertDontSeeText('Aisyah Karim');
    }

    public function test_invalid_material_is_not_found(): void
    {
        $this->actingAs($this->teacher->user)
            ->get('/guru/penilaian/materi-lain')
            ->assertNotFound();
    }

    public function test_guru_cannot_open_another_teachers_placement(): void
    {
        $this->actingAs($this->teacher->user)
            ->get(route('guru.assessments.students.show', [
                'material' => 'tahfidz',
                'studentPlacement' => $this->otherPlacement->id,
            ]))
            ->assertNotFound();
    }

    public function test_placeholder_detail_can_be_opened_with_placement_context(): void
    {
        $this->actingAs($this->teacher->user)
            ->get(route('guru.assessments.students.show', [
                'material' => 'tilawah',
                'studentPlacement' => $this->placement->id,
            ]))
            ->assertOk()
            ->assertSeeText('Aisyah Karim')
            ->assertSeeText('NIS-001')
            ->assertSeeText('VII-A')
            ->assertSeeText('2026/2027')
            ->assertSeeText('Ganjil')
            ->assertSeeText('Tilawah')
            ->assertSeeText('Kembali')
            ->assertDontSeeText('KELAS-LAMA');
    }

    public function test_detail_shows_daily_and_final_tabs_with_daily_as_default(): void
    {
        $this->actingAs($this->teacher->user)
            ->get(route('guru.assessments.students.show', [
                'material' => 'tahfidz',
                'studentPlacement' => $this->placement->id,
            ]))
            ->assertOk()
            ->assertSeeText('Perkembangan Harian')
            ->assertSeeText('Penilaian Akhir')
            ->assertSee('id="daily-tab"', false)
            ->assertSee('aria-selected="true"', false)
            ->assertSee('id="daily-panel"', false)
            ->assertSee('id="final-panel"', false)
            ->assertSeeText('Tambah Prestasi')
            ->assertSeeText('Belum ada prestasi harian.')
            ->assertSeeText('Belum ada data perkembangan.')
            ->assertSeeText('Penilaian akhir dapat diisi setelah data perkembangan ditambahkan.');
    }

    public function test_tahfidz_detail_uses_tahfidz_final_assessment_layout(): void
    {
        $this->actingAs($this->teacher->user)
            ->get(route('guru.assessments.students.show', [
                'material' => 'tahfidz',
                'studentPlacement' => $this->placement->id,
            ]))
            ->assertOk()
            ->assertSeeText('Materi Tahfidz')
            ->assertSeeText('Prestasi Akhir')
            ->assertDontSeeText('Nilai Akhir')
            ->assertDontSeeText('UTS');
    }

    public function test_tilawah_detail_uses_tilawah_final_assessment_layout(): void
    {
        $this->actingAs($this->teacher->user)
            ->get(route('guru.assessments.students.show', [
                'material' => 'tilawah',
                'studentPlacement' => $this->placement->id,
            ]))
            ->assertOk()
            ->assertSeeText('Materi Tilawah')
            ->assertSeeText('Prestasi Harian Kelancaran')
            ->assertSeeText('Prestasi Harian Tajwid')
            ->assertSeeText('Prestasi Harian Makhraj')
            ->assertDontSeeText('Nilai Kelancaran')
            ->assertDontSeeText('UTS');
    }

    public function test_legacy_score_without_placement_context_is_not_mapped_assumptively(): void
    {
        TahfidzScore::create([
            'student_id' => $this->placement->student_id,
            'academic_year' => $this->activePeriod->academic_year,
            'semester' => $this->activePeriod->semester,
            'month_year' => 'Juli 2026',
            'juz' => 'Juz Record Lama',
            'surah' => 'Catatan Lama Tanpa Placement',
            'nilai_harian' => 90,
            'prestasi_harian' => 'Baik',
        ]);

        $this->actingAs($this->teacher->user)
            ->get(route('guru.assessments.students.show', [
                'material' => 'tahfidz',
                'studentPlacement' => $this->placement->id,
            ]))
            ->assertOk()
            ->assertSeeText('Belum ada prestasi harian.')
            ->assertDontSeeText('Juz Record Lama')
            ->assertDontSeeText('Catatan Lama Tanpa Placement');
    }

    public function test_admin_and_student_are_denied_from_guru_detail(): void
    {
        $url = route('guru.assessments.students.show', [
            'material' => 'tahfidz',
            'studentPlacement' => $this->placement->id,
        ]);

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->getJson($url)
            ->assertForbidden();

        $this->actingAs(User::factory()->create(['role' => 'student']))
            ->getJson($url)
            ->assertForbidden();
    }

    public function test_invalid_material_is_not_found_on_detail_route(): void
    {
        $this->actingAs($this->teacher->user)
            ->get('/guru/penilaian/materi-lain/siswa/'.$this->placement->id)
            ->assertNotFound();
    }

    public function test_unassigned_class_filter_is_not_found(): void
    {
        $this->actingAs($this->teacher->user)
            ->get(route('guru.assessments.students', [
                'material' => 'tahfidz',
                'class_assignment_id' => $this->otherClass->id,
            ]))
            ->assertNotFound();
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

    private function createStudent(string $name, string $nis): Student
    {
        $user = User::factory()->create([
            'name' => $name,
            'role' => 'student',
        ]);

        return Student::create([
            'user_id' => $user->id,
            'nis' => $nis,
            'class' => 'KELAS-LAMA',
        ]);
    }

    private function createClass(AcademicPeriod $period, string $name, Teacher $teacher): ClassAssignment
    {
        return ClassAssignment::create([
            'academic_period_id' => $period->id,
            'class_name' => $name,
            'homeroom_teacher_id' => $teacher->user_id,
        ]);
    }

    private function createPlacement(Student $student, ClassAssignment $class, Teacher $teacher): StudentPlacement
    {
        $period = $class->academicPeriod;
        $placement = StudentPlacement::create([
            'student_id' => $student->id,
            'academic_period_id' => $period->id,
            'class_assignment_id' => $class->id,
            'class' => $class->class_name,
            'academic_year' => $period->academic_year,
            'semester' => $period->semester,
        ]);
        $placement->teachers()->attach($teacher->id);

        return $placement;
    }
}
