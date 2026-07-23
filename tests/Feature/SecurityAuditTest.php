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

class SecurityAuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_successful_login_regenerates_the_session_id(): void
    {
        $user = User::factory()->create([
            'email' => 'admin@example.test',
            'password' => 'password-kuat',
            'role' => 'admin',
        ]);

        $this->get(route('login'));
        $oldSessionId = $this->app['session']->getId();

        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'password-kuat',
        ])->assertRedirect(route('admin.students.index'));

        $this->assertNotSame($oldSessionId, $this->app['session']->getId());
    }

    public function test_login_endpoint_is_rate_limited(): void
    {
        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.10'])
                ->post(route('login'), [
                    'email' => 'tidak-ada@example.test',
                    'password' => 'salah',
                ])->assertRedirect();
        }

        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.10'])
            ->postJson(route('login'), [
                'email' => 'tidak-ada@example.test',
                'password' => 'salah',
            ])->assertTooManyRequests();
    }

    public function test_guru_cannot_store_legacy_scores_for_an_unassigned_student(): void
    {
        $teacherUser = User::factory()->create(['role' => 'guru']);
        $teacher = Teacher::create(['user_id' => $teacherUser->id]);
        $studentUser = User::factory()->create(['role' => 'student']);
        $student = Student::create([
            'user_id' => $studentUser->id,
            'nis' => 'AUDIT-001',
            'class' => '',
        ]);
        $period = AcademicPeriod::create([
            'academic_year' => '2026/2027',
            'semester' => 'Ganjil',
            'is_active' => true,
        ]);
        $class = ClassAssignment::create([
            'academic_period_id' => $period->id,
            'class_name' => 'VI-A',
            'homeroom_teacher_id' => $teacherUser->id,
        ]);
        StudentPlacement::create([
            'student_id' => $student->id,
            'academic_period_id' => $period->id,
            'class_assignment_id' => $class->id,
            'class' => 'VI-A',
            'academic_year' => '2026/2027',
            'semester' => 'Ganjil',
        ]);

        $this->actingAs($teacherUser)
            ->postJson(route('guru.scores.store'), [
                'student_id' => $student->id,
                'academic_year' => '2026/2027',
                'semester' => 'Ganjil',
            ])->assertForbidden();

        $this->assertDatabaseCount('tahfidz_scores', 0);
        $this->assertDatabaseCount('tilawah_scores', 0);
        $this->assertDatabaseMissing('placement_teacher', [
            'student_placement_id' => StudentPlacement::firstOrFail()->id,
            'teacher_id' => $teacher->id,
        ]);
    }

    public function test_seeder_does_not_create_public_default_accounts(): void
    {
        $this->seed();

        $this->assertDatabaseCount('users', 0);
    }
}
