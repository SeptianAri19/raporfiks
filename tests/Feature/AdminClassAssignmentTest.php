<?php

namespace Tests\Feature;

use App\Models\AcademicPeriod;
use App\Models\ClassAssignment;
use App\Models\Student;
use App\Models\StudentPlacement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminClassAssignmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_class_with_guru_as_homeroom(): void
    {
        $period = $this->period();
        $guru = User::factory()->create(['role' => 'guru']);
        $this->actingAs($this->admin())->post(route('admin.settings.classes.store'), $this->payload($period, $guru))->assertRedirect();
        $this->assertDatabaseHas('class_assignments', ['class_name' => 'Tahfidz', 'homeroom_teacher_id' => $guru->id]);
    }

    public function test_non_guru_rejected_and_class_unique_per_period(): void
    {
        $period = $this->period();
        $guru = User::factory()->create(['role' => 'guru']);
        $this->actingAs($this->admin())->post(route('admin.settings.classes.store'), $this->payload($period, User::factory()->create(['role' => 'student'])))->assertSessionHasErrors('homeroom_teacher_id');
        ClassAssignment::create($this->payload($period, $guru));
        $this->post(route('admin.settings.classes.store'), $this->payload($period, $guru))->assertSessionHasErrors('class_name');
        $other = $this->period(['semester' => 'Genap']);
        $this->post(route('admin.settings.classes.store'), $this->payload($other, $guru))->assertRedirect();
        $this->assertDatabaseCount('class_assignments', 2);
    }

    public function test_used_class_cannot_be_deleted_and_non_admin_is_denied(): void
    {
        $period = $this->period();
        $guru = User::factory()->create(['role' => 'guru']);
        $class = ClassAssignment::create($this->payload($period, $guru));
        $studentUser = User::factory()->create(['role' => 'student']);
        $student = Student::create(['user_id' => $studentUser->id, 'nis' => 'X1', 'class' => '']);
        StudentPlacement::create(['student_id' => $student->id, 'academic_period_id' => $period->id, 'class_assignment_id' => $class->id, 'class' => 'Tahfidz', 'academic_year' => $period->academic_year, 'semester' => $period->semester]);
        $this->actingAs($this->admin())->delete(route('admin.settings.classes.destroy', $class))->assertSessionHasErrors('class');
        $this->assertDatabaseHas('class_assignments', ['id' => $class->id]);
        $this->actingAs($studentUser)->postJson(route('admin.settings.classes.store'), $this->payload($period, $guru))->assertForbidden();
    }

    public function test_admin_can_update_and_delete_an_unused_class(): void
    {
        $period = $this->period();
        $guru = User::factory()->create(['role' => 'guru']);
        $replacementGuru = User::factory()->create(['role' => 'guru']);
        $class = ClassAssignment::create($this->payload($period, $guru));

        $this->actingAs($this->admin())
            ->put(route('admin.settings.classes.update', $class), [
                'academic_period_id' => $period->id,
                'class_name' => 'Tahfidz A',
                'homeroom_teacher_id' => $replacementGuru->id,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('class_assignments', [
            'id' => $class->id,
            'class_name' => 'Tahfidz A',
            'homeroom_teacher_id' => $replacementGuru->id,
        ]);

        $this->delete(route('admin.settings.classes.destroy', $class))
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('class_assignments', ['id' => $class->id]);
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function period(array $overrides = []): AcademicPeriod
    {
        return AcademicPeriod::firstOrCreate(array_merge(['academic_year' => '2025/2026', 'semester' => 'Ganjil'], $overrides));
    }

    private function payload(AcademicPeriod $period, User $guru): array
    {
        return ['academic_period_id' => $period->id, 'class_name' => 'Tahfidz', 'homeroom_teacher_id' => $guru->id];
    }
}
