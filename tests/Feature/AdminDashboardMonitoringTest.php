<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardMonitoringTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_dashboard_redirects_to_student_data(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertRedirect(route('admin.students.index'));
    }

    public function test_authenticated_admin_root_redirects_to_student_data(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get('/')
            ->assertRedirect(route('admin.students.index'));
    }

    public function test_non_admin_roles_are_still_rejected_from_dashboard_route(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'guru']))
            ->getJson(route('admin.dashboard'))
            ->assertForbidden();

        $this->actingAs(User::factory()->create(['role' => 'student']))
            ->getJson(route('admin.dashboard'))
            ->assertForbidden();
    }
}
