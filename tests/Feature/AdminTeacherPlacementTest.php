<?php

namespace Tests\Feature;

use App\Models\AcademicPeriod;
use App\Models\ClassAssignment;
use App\Models\Student;
use App\Models\StudentPlacement;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminTeacherPlacementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_open_teacher_page(): void
    {
        $this->actingAs($this->userWithRole('admin'))
            ->get(route('admin.teachers.index'))
            ->assertOk();
    }

    public function test_non_admin_is_denied_from_teacher_page(): void
    {
        $this->actingAs($this->userWithRole('guru'))
            ->getJson(route('admin.teachers.index'))
            ->assertForbidden();
    }

    public function test_admin_can_create_teacher_and_password_is_hashed(): void
    {
        $this->actingAs($this->userWithRole('admin'))
            ->post(route('admin.teachers.store'), $this->teacherPayload())
            ->assertRedirect(route('admin.teachers.index'));

        $teacher = User::with('teacher')->where('email', 'guru@example.test')->firstOrFail();

        $this->assertSame('guru', $teacher->role);
        $this->assertNotNull($teacher->teacher);
        $this->assertTrue(Hash::check('password123', $teacher->password));
        $this->assertNotSame('password123', $teacher->password);
    }

    public function test_teacher_email_must_be_unique(): void
    {
        $this->createTeacher('G-001', 'guru@example.test');

        $this->actingAs($this->userWithRole('admin'))
            ->post(route('admin.teachers.store'), $this->teacherPayload())
            ->assertSessionHasErrors(['email']);
    }

    public function test_edit_without_password_keeps_old_password_and_with_password_replaces_it(): void
    {
        $teacher = $this->createTeacher('G-001', 'guru@example.test');
        $oldHash = $teacher->user->password;
        $admin = $this->userWithRole('admin');

        $this->actingAs($admin)->put(route('admin.teachers.update', $teacher->user), [
            'name' => 'Guru Diperbarui',
            'email' => 'guru@example.test',
            'password' => '',
        ])->assertRedirect(route('admin.teachers.index'));

        $this->assertSame($oldHash, $teacher->user->fresh()->password);

        $this->put(route('admin.teachers.update', $teacher->user), [
            'name' => 'Guru Diperbarui',
            'email' => 'guru@example.test',
            'password' => 'password-baru',
        ])->assertRedirect(route('admin.teachers.index'));

        $this->assertTrue(Hash::check('password-baru', $teacher->user->fresh()->password));
    }

    public function test_admin_can_reset_teacher_password_with_confirmation(): void
    {
        $teacher = $this->createTeacher('G-001', 'guru@example.test');

        $this->actingAs($this->userWithRole('admin'))
            ->patch(route('admin.teachers.password.update', $teacher->user), [
                'password' => 'password-baru',
                'password_confirmation' => 'password-baru',
            ])
            ->assertRedirect(route('admin.teachers.index'));

        $passwordHash = $teacher->user->fresh()->password;

        $this->assertTrue(Hash::check('password-baru', $passwordHash));
        $this->assertNotSame('password-baru', $passwordHash);
    }

    public function test_reset_teacher_password_requires_matching_confirmation(): void
    {
        $teacher = $this->createTeacher('G-001', 'guru@example.test');
        $oldHash = $teacher->user->password;

        $this->actingAs($this->userWithRole('admin'))
            ->patch(route('admin.teachers.password.update', $teacher->user), [
                'password' => 'password-baru',
                'password_confirmation' => 'berbeda',
            ])
            ->assertSessionHasErrorsIn('resetPassword', ['password']);

        $this->assertSame($oldHash, $teacher->user->fresh()->password);
    }

    public function test_admin_can_delete_unused_teacher(): void
    {
        $teacher = $this->createTeacher('G-001', 'guru@example.test');

        $this->actingAs($this->userWithRole('admin'))
            ->delete(route('admin.teachers.destroy', $teacher->user))
            ->assertRedirect(route('admin.teachers.index'));

        $this->assertDatabaseMissing('users', ['id' => $teacher->user_id]);
        $this->assertDatabaseMissing('teachers', ['id' => $teacher->id]);
    }

    public function test_teacher_used_as_homeroom_teacher_is_not_deleted(): void
    {
        $teacher = $this->createTeacher('G-001', 'guru@example.test');
        $this->classAssignment($this->period(), 'VII-A', $teacher);

        $this->actingAs($this->userWithRole('admin'))
            ->delete(route('admin.teachers.destroy', $teacher->user))
            ->assertRedirect(route('admin.teachers.index'))
            ->assertSessionHasErrors(['teacher']);

        $this->assertDatabaseHas('users', ['id' => $teacher->user_id]);
        $this->assertDatabaseHas('teachers', ['id' => $teacher->id]);
    }

    public function test_admin_can_open_student_placement_page(): void
    {
        $this->actingAs($this->userWithRole('admin'))
            ->get(route('admin.student-placements.index'))
            ->assertOk()
            ->assertDontSee('primary_teacher_id')
            ->assertDontSee('Guru Utama');
    }

    public function test_initial_student_and_teacher_search_returns_five_options(): void
    {
        for ($i = 0; $i < 6; $i++) {
            $this->createStudent();
            $this->createTeacher('G-'.$i, "guru{$i}@example.test");
        }

        $this->actingAs($this->userWithRole('admin'))
            ->getJson(route('admin.student-placements.search-students'))->assertJsonCount(5);
        $this->getJson(route('admin.student-placements.search-teachers'))->assertJsonCount(5);
    }

    public function test_admin_can_create_placement_with_multiple_teachers(): void
    {
        $admin = $this->userWithRole('admin');
        $student = $this->createStudent();
        $teacherA = $this->createTeacher('G-001', 'guru1@example.test');
        $teacherB = $this->createTeacher('G-002', 'guru2@example.test');

        $this->actingAs($admin)
            ->post(route('admin.student-placements.store'), $this->placementPayload($student, [$teacherA, $teacherB]))
            ->assertRedirect(route('admin.student-placements.index'));

        $placement = StudentPlacement::with('teachers')->firstOrFail();

        $this->assertSame($student->id, $placement->student_id);
        $this->assertCount(2, $placement->teachers);
    }

    public function test_admin_can_update_placement(): void
    {
        $admin = $this->userWithRole('admin');
        $student = $this->createStudent();
        $teacherA = $this->createTeacher('G-001', 'guru1@example.test');
        $teacherB = $this->createTeacher('G-002', 'guru2@example.test');

        $placement = StudentPlacement::create([
            'student_id' => $student->id,
            'academic_period_id' => $this->period()->id,
            'class_assignment_id' => $this->classAssignment($this->period(), 'VII-A', $teacherA)->id,
            'class' => 'VII-A',
            'academic_year' => '2023/2024',
            'semester' => 'Ganjil',
        ]);
        $placement->teachers()->sync([$teacherA->id]);

        $this->actingAs($admin)
            ->put(route('admin.student-placements.update', $placement), array_merge($this->placementPayload($student, [$teacherB], [
                'class_assignment_id' => $this->classAssignment($this->period(['semester' => 'Genap']), 'VIII-A', $teacherB)->id,
                'semester' => 'Genap',
            ]), ['student_id' => $student->id]))
            ->assertRedirect(route('admin.student-placements.index'));

        $placement->refresh();

        $this->assertSame('VIII-A', $placement->class);
        $this->assertSame('Genap', $placement->semester);
        $this->assertSame([$teacherB->id], $placement->teachers()->pluck('teachers.id')->all());
    }

    public function test_admin_can_delete_placement_without_deleting_student_or_teacher(): void
    {
        $admin = $this->userWithRole('admin');
        $student = $this->createStudent();
        $teacher = $this->createTeacher('G-001', 'guru1@example.test');
        $placement = StudentPlacement::create([
            'student_id' => $student->id,
            'academic_period_id' => $this->period()->id,
            'class_assignment_id' => $this->classAssignment($this->period(), 'VII-A', $teacher)->id,
            'class' => 'VII-A',
            'academic_year' => '2023/2024',
            'semester' => 'Ganjil',
        ]);
        $placement->teachers()->sync([$teacher->id]);

        $this->actingAs($admin)
            ->delete(route('admin.student-placements.destroy', $placement))
            ->assertRedirect(route('admin.student-placements.index'));

        $this->assertDatabaseMissing('student_placements', ['id' => $placement->id]);
        $this->assertDatabaseHas('students', ['id' => $student->id]);
        $this->assertDatabaseHas('teachers', ['id' => $teacher->id]);
    }

    public function test_non_admin_is_denied_from_student_placements(): void
    {
        $this->actingAs($this->userWithRole('student'))
            ->getJson(route('admin.student-placements.index'))
            ->assertForbidden();
    }

    public function test_student_search_endpoint_finds_name_or_nis(): void
    {
        $student = $this->createStudent();

        $this->actingAs($this->userWithRole('admin'))
            ->getJson(route('admin.student-placements.search-students', ['q' => $student->nis]))
            ->assertOk()->assertJsonFragment(['id' => $student->id]);
    }

    public function test_same_student_is_unique_per_period_but_allowed_in_different_periods(): void
    {
        $admin = $this->userWithRole('admin');
        $student = $this->createStudent();
        $teacher = $this->createTeacher('G-001', 'guru@example.test');

        $this->actingAs($admin)->post(route('admin.student-placements.store'), $this->placementPayload($student, [$teacher]))->assertRedirect();
        $this->post(route('admin.student-placements.store'), $this->placementPayload($student, [$teacher]))->assertRedirect();
        $otherClass = $this->classAssignment($this->period(), 'VIII-A', $teacher);
        $this->post(route('admin.student-placements.store'), $this->placementPayload($student, [$teacher], ['class_assignment_id' => $otherClass->id]))->assertRedirect();

        $this->assertDatabaseCount('student_placements', 2);
        $this->assertSame(['VII-A', 'VIII-A'], StudentPlacement::orderBy('id')->pluck('class')->all());
    }

    public function test_placement_index_paginates_ten_and_keeps_filters(): void
    {
        $student = $this->createStudent();
        $teacher = $this->createTeacher('G-001', 'guru@example.test');
        $period = $this->period();

        for ($i = 0; $i < 11; $i++) {
            $user = User::factory()->create(['name' => 'Siswa '.$i, 'role' => 'student']);
            $item = Student::create(['user_id' => $user->id, 'nis' => 'P-'.$i, 'class' => '']);
            $placement = StudentPlacement::create(['student_id' => $item->id, 'academic_period_id' => $period->id, 'class' => 'VII-A', 'academic_year' => '2023/2024', 'semester' => 'Ganjil']);
            $placement->update(['class_assignment_id' => $this->classAssignment($period, 'VII-A', $teacher)->id]);
            $placement->teachers()->sync([$teacher->id]);
        }

        $class = $this->classAssignment($period, 'VII-A', $teacher);
        $this->actingAs($this->userWithRole('admin'))->get(route('admin.student-placements.index', ['class_assignment_id' => $class->id]))
            ->assertOk()->assertViewHas('placements', fn ($placements) => $placements->count() === 10 && str_contains($placements->nextPageUrl(), 'class_assignment_id='));
    }

    private function userWithRole(string $role): User
    {
        return User::factory()->create(['role' => $role]);
    }

    private function createStudent(): Student
    {
        $user = $this->userWithRole('student');

        return Student::create([
            'user_id' => $user->id,
            'nis' => 'S-'.$user->id,
            'class' => 'VII-A',
        ]);
    }

    private function createTeacher(string $employeeNumber, string $email): Teacher
    {
        $user = User::factory()->create([
            'name' => 'Guru Test',
            'email' => $email,
            'role' => 'guru',
        ]);

        return Teacher::create([
            'user_id' => $user->id,
            'employee_number' => $employeeNumber,
            'position' => 'Guru Tahfidz',
        ]);
    }

    private function teacherPayload(array $overrides = []): array
    {
        return array_merge([
            'employee_number' => 'G-001',
            'name' => 'Guru Test',
            'position' => 'Guru Tahfidz',
            'email' => 'guru@example.test',
            'password' => 'password123',
        ], $overrides);
    }

    private function placementPayload(Student $student, array $teachers, array $overrides = []): array
    {
        return array_merge([
            'student_ids' => [$student->id],
            'academic_year' => '2023/2024',
            'semester' => 'Ganjil',
            'class_assignment_id' => $this->classAssignment($this->period(), 'VII-A', $teachers[0])->id,
            'teacher_ids' => array_map(fn (Teacher $teacher) => $teacher->id, $teachers),
        ], $overrides);
    }

    private function period(array $overrides = []): AcademicPeriod
    {
        return AcademicPeriod::firstOrCreate(array_merge(['academic_year' => '2023/2024', 'semester' => 'Ganjil'], $overrides));
    }

    private function classAssignment(AcademicPeriod $period, string $class, Teacher $teacher): ClassAssignment
    {
        return ClassAssignment::firstOrCreate(['academic_period_id' => $period->id, 'class_name' => $class], ['homeroom_teacher_id' => $teacher->user_id]);
    }
}
