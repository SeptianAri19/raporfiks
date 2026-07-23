<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminMvpUiTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_login_redirects_to_student_data(): void
    {
        User::factory()->create([
            'email' => 'admin@example.test',
            'password' => Hash::make('password123'),
            'role' => 'admin',
        ]);

        $this->post('/login', [
            'email' => 'admin@example.test',
            'password' => 'password123',
        ])->assertRedirect(route('admin.students.index'));
    }

    public function test_admin_pages_use_shared_table_and_safe_teacher_password_status(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        User::factory()->create([
            'name' => 'Guru Aman',
            'role' => 'guru',
        ]);

        $studentPage = $this->actingAs($admin)->get(route('admin.students.index'));
        $studentPage->assertOk()
            ->assertSee('admin-table', false)
            ->assertSeeText('No')
            ->assertSeeText('File data akun berisi kredensial siswa. Simpan dan bagikan dengan aman.')
            ->assertDontSeeText('Dashboard');

        $teacherPage = $this->get(route('admin.teachers.index'));
        $teacherPage->assertOk()
            ->assertSee('admin-table', false)
            ->assertSeeText('Password')
            ->assertSee('••••••••', false)
            ->assertDontSee('visibility', false);

        $placementPage = $this->get(route('admin.student-placements.index'));
        $placementPage->assertOk()
            ->assertSee('admin-table', false)
            ->assertSeeText('No')
            ->assertDontSeeText('Rekap');
    }
}
