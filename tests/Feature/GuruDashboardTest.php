<?php

namespace Tests\Feature;

use App\Models\AcademicPeriod;
use App\Models\ClassAssignment;
use App\Models\Student;
use App\Models\StudentPlacement;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuruDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_lists_only_placements_assigned_to_logged_in_teacher(): void
    {
        $currentPeriod = $this->createPeriod('2026/2027', 'Ganjil', true);
        $olderPeriod = $this->createPeriod('2025/2026', 'Genap', false);
        $teacher = $this->createTeacher('Guru Dashboard');
        $otherTeacher = $this->createTeacher('Guru Lain');
        $currentClass = $this->createClass($currentPeriod, 'VII-A', $teacher);
        $secondCurrentClass = $this->createClass($currentPeriod, 'VII-B', $teacher);
        $olderClass = $this->createClass($olderPeriod, 'VI-B', $teacher);
        $otherClass = $this->createClass($currentPeriod, 'VIII-A', $otherTeacher);
        $student = $this->createStudent('Aisyah', 'NIS-001');
        $currentPlacement = $this->createPlacement($currentClass, $teacher, $student);
        $secondCurrentPlacement = $this->createPlacement($secondCurrentClass, $teacher, $student);
        $this->createPlacement($olderClass, $teacher, $student);
        $this->createPlacement($otherClass, $otherTeacher, $this->createStudent('Siswa Guru Lain', 'NIS-999'));

        $response = $this->actingAs($teacher->user)->get(route('guru.dashboard'));

        $response
            ->assertOk()
            ->assertViewIs('guru.dashboard')
            ->assertViewHas('placements', fn ($placements): bool => $placements->total() === 2
                && $placements->first()->is($currentPlacement)
                && $placements->last()->is($secondCurrentPlacement))
            ->assertSeeText('Dashboard Guru')
            ->assertSeeText('Daftar siswa yang Anda ampu.')
            ->assertSeeText('NIS-001')
            ->assertSeeText('VII-A')
            ->assertSeeText('VII-B')
            ->assertDontSeeText('VI-B')
            ->assertDontSeeText('Siswa Guru Lain')
            ->assertDontSeeText('Kelengkapan Prestasi')
            ->assertDontSeeText('Rekap Prestasi')
            ->assertDontSee('data-testid="stat-', false)
            ->assertSee('guru-dashboard-table', false)
            ->assertSee('title="Lihat Detail Siswa"', false)
            ->assertSee('aria-label="Lihat Detail Siswa"', false)
            ->assertSee(route('guru.assessments.materials', ['student_placement_id' => $currentPlacement->id]), false);
    }

    public function test_search_and_class_filter_are_scoped_to_teacher_placements(): void
    {
        $period = $this->createPeriod('2026/2027', 'Ganjil', true);
        $teacher = $this->createTeacher('Guru Filter');
        $classA = $this->createClass($period, 'VII-A', $teacher);
        $classB = $this->createClass($period, 'VII-B', $teacher);
        $this->createPlacement($classA, $teacher, $this->createStudent('Aisyah', 'NIS-001'));
        $this->createPlacement($classB, $teacher, $this->createStudent('Bilal', 'NIS-002'));

        $this->actingAs($teacher->user)
            ->get(route('guru.dashboard', ['search' => 'NIS-002', 'class_assignment_id' => $classB->id]))
            ->assertOk()
            ->assertSeeText('Bilal')
            ->assertDontSeeText('Aisyah');

        $this->get(route('guru.dashboard', ['search' => 'tidak-ada']))
            ->assertOk()
            ->assertSeeText('Siswa tidak ditemukan.');
    }

    public function test_dashboard_has_clear_empty_state_when_teacher_has_no_placement(): void
    {
        $teacher = $this->createTeacher('Guru Tanpa Siswa');

        $this->actingAs($teacher->user)
            ->get(route('guru.dashboard'))
            ->assertOk()
            ->assertSeeText('Belum ada siswa yang ditempatkan kepada Anda.')
            ->assertDontSee('data-testid="stat-', false);
    }

    public function test_dashboard_shows_normalized_whatsapp_links_with_report_update_message(): void
    {
        $period = $this->createPeriod('2026/2027', 'Ganjil', true);
        $teacher = $this->createTeacher('Guru WhatsApp');
        $class = $this->createClass($period, 'VII-A', $teacher);
        $students = [
            $this->createStudent('Aisyah', 'NIS-001', '081234567890'),
            $this->createStudent('Bilal', 'NIS-002', '+6281234567891'),
            $this->createStudent('Citra', 'NIS-003', '6281234567892'),
        ];

        foreach ($students as $student) {
            $this->createPlacement($class, $teacher, $student);
        }

        $response = $this->actingAs($teacher->user)->get(route('guru.dashboard'));

        foreach ([
            ['student' => $students[0], 'number' => '6281234567890'],
            ['student' => $students[1], 'number' => '6281234567891'],
            ['student' => $students[2], 'number' => '6281234567892'],
        ] as $expected) {
            $message = "Assalamu'alaikum warahmatullahi wabarakatuh.\n\nKami informasikan bahwa rapor Tahfidz dan Tilawah ananda {$expected['student']->user->name} telah diperbarui dan sudah dapat dilihat melalui E-Raport MIM Al-Akbar Pandeyan.\n\nSilakan akses:\nhttps://rapor.mimalakbarpandeyan.sch.id\n\nTerima kasih.";
            $response->assertSee(
                'https://wa.me/'.$expected['number'].'?text='.rawurlencode($message),
                false,
            );
        }

        $response->assertSee('target="_blank"', false)
            ->assertSee('rel="noopener noreferrer"', false)
            ->assertSee('title="Kirim WhatsApp ke Aisyah"', false)
            ->assertSee('data-testid="whatsapp-icon"', false)
            ->assertSee('.guru-dashboard-action { width: 100px; min-width: 100px;', false);
    }

    public function test_dashboard_does_not_create_whatsapp_link_when_phone_number_is_empty(): void
    {
        $period = $this->createPeriod('2026/2027', 'Ganjil', true);
        $teacher = $this->createTeacher('Guru WhatsApp');
        $class = $this->createClass($period, 'VII-A', $teacher);
        $student = $this->createStudent('Aisyah', 'NIS-001');
        $this->createPlacement($class, $teacher, $student);

        $this->actingAs($teacher->user)->get(route('guru.dashboard'))
            ->assertOk()
            ->assertDontSee('https://wa.me/', false)
            ->assertSee('title="No HP belum tersedia"', false)
            ->assertSee('aria-disabled="true"', false);
    }

    public function test_non_guru_users_cannot_open_guru_dashboard(): void
    {
        foreach (['admin', 'student'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]))
                ->getJson(route('guru.dashboard'))
                ->assertForbidden();
        }
    }

    public function test_dashboard_paginates_and_numbering_continues_globally(): void
    {
        $period = $this->createPeriod('2026/2027', 'Ganjil', true);
        $teacher = $this->createTeacher('Guru Pagination');
        $class = $this->createClass($period, 'VII-A', $teacher);

        foreach (range(1, 16) as $number) {
            $this->createPlacement(
                $class,
                $teacher,
                $this->createStudent('Siswa '.str_pad((string) $number, 2, '0', STR_PAD_LEFT), 'NIS-'.$number),
            );
        }

        $this->actingAs($teacher->user)
            ->get(route('guru.dashboard', ['page' => 2]))
            ->assertOk()
            ->assertViewHas('placements', fn ($placements): bool => $placements->total() === 16
                && $placements->currentPage() === 2
                && $placements->count() === 1)
            ->assertSee('class="guru-dashboard-number">16</td>', false);
    }

    public function test_dashboard_uses_material_picker_before_existing_detail_route(): void
    {
        $period = $this->createPeriod('2026/2027', 'Ganjil', true);
        $teacher = $this->createTeacher('Guru Materi');
        $otherTeacher = $this->createTeacher('Guru Lain');
        $class = $this->createClass($period, 'VII-A', $teacher);
        $placement = $this->createPlacement($class, $teacher, $this->createStudent('Aisyah', 'NIS-001'));

        $this->actingAs($teacher->user)
            ->get(route('guru.assessments.materials', ['student_placement_id' => $placement->id]))
            ->assertOk()
            ->assertSee(route('guru.assessments.students.show', [
                'material' => 'tahfidz',
                'studentPlacement' => $placement->id,
            ]), false)
            ->assertSee(route('guru.assessments.students.show', [
                'material' => 'tilawah',
                'studentPlacement' => $placement->id,
            ]), false);

        $this->actingAs($otherTeacher->user)
            ->get(route('guru.assessments.students.show', [
                'material' => 'tahfidz',
                'studentPlacement' => $placement->id,
            ]))
            ->assertNotFound();
    }

    private function createPeriod(string $year, string $semester, bool $active): AcademicPeriod
    {
        return AcademicPeriod::create([
            'academic_year' => $year,
            'semester' => $semester,
            'is_active' => $active,
        ]);
    }

    private function createTeacher(string $name): Teacher
    {
        $user = User::factory()->create(['name' => $name, 'role' => 'guru']);

        return Teacher::create([
            'user_id' => $user->id,
            'employee_number' => 'G-'.$user->id,
            'position' => 'Guru Al-Quran',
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

    private function createStudent(string $name, string $nis, ?string $phoneNumber = null): Student
    {
        $user = User::factory()->create(['name' => $name, 'role' => 'student']);

        return Student::create([
            'user_id' => $user->id,
            'nis' => $nis,
            'phone_number' => $phoneNumber,
            'class' => '',
        ]);
    }

    private function createPlacement(
        ClassAssignment $class,
        Teacher $teacher,
        Student $student,
    ): StudentPlacement {
        $placement = StudentPlacement::create([
            'student_id' => $student->id,
            'academic_period_id' => $class->academic_period_id,
            'class_assignment_id' => $class->id,
            'class' => $class->class_name,
            'academic_year' => $class->academicPeriod->academic_year,
            'semester' => $class->academicPeriod->semester,
        ]);
        $placement->teachers()->attach($teacher->id);

        return $placement;
    }
}
