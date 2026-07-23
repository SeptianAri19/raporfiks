<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\Student;
use App\Models\User;
use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Contracts\View\View as ViewContract;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $fakeView = Mockery::mock(ViewContract::class);
        $fakeView->shouldReceive('render')->andReturn('');
        $fakeView->shouldReceive('with')->andReturnSelf();
        $fakeView->shouldReceive('nest')->andReturnSelf();

        $fakeViewFactory = Mockery::mock(ViewFactory::class);
        $fakeViewFactory->shouldReceive('make')->andReturn($fakeView);
        $fakeViewFactory->shouldReceive('exists')->andReturn(true);
        $fakeViewFactory->shouldReceive('share')->andReturn(null);
        $fakeViewFactory->shouldReceive('replaceNamespace')->andReturn(null);

        $this->app->instance('view', $fakeViewFactory);
        $this->app->instance(ViewFactory::class, $fakeViewFactory);
    }

    public function test_admin_can_open_admin_dashboard_students_and_settings(): void
    {
        $admin = $this->userWithRole('admin');

        $this->getAs($admin, route('admin.dashboard'))
            ->assertRedirect(route('admin.students.index'));
        $this->getAs($admin, route('admin.students.index'))->assertOk();
        $this->getAs($admin, route('admin.settings.index'))->assertOk();
    }

    public function test_admin_is_denied_from_guru_score_routes(): void
    {
        $admin = $this->userWithRole('admin');

        $this->getJsonAs($admin, route('guru.scores.index'))->assertForbidden();
        $this->postJsonAs($admin, route('guru.scores.store'))->assertForbidden();
    }

    public function test_guru_can_open_score_input(): void
    {
        $this->seedScoreInputSettings();
        $guru = $this->userWithRole('guru');

        $this->getAs($guru, route('guru.dashboard'))->assertOk();
        $this->getAs($guru, route('guru.scores.index'))->assertOk();
    }

    public function test_guru_is_denied_from_admin_students_and_settings(): void
    {
        $guru = $this->userWithRole('guru');

        $this->getJsonAs($guru, route('admin.students.index'))->assertForbidden();
        $this->getJsonAs($guru, route('admin.settings.index'))->assertForbidden();
    }

    public function test_student_can_open_student_dashboard(): void
    {
        $studentUser = $this->userWithRole('student');
        Student::create([
            'user_id' => $studentUser->id,
            'nis' => 'DEV001',
            'class' => 'VII-A',
        ]);

        $this->getAs($studentUser, route('student.dashboard'))->assertOk();
    }

    public function test_student_is_denied_from_admin_and_guru_areas(): void
    {
        $studentUser = $this->userWithRole('student');

        $this->getJsonAs($studentUser, route('admin.dashboard'))->assertForbidden();
        $this->getJsonAs($studentUser, route('admin.students.index'))->assertForbidden();
        $this->getJsonAs($studentUser, route('admin.settings.index'))->assertForbidden();
        $this->getJsonAs($studentUser, route('guru.dashboard'))->assertForbidden();
        $this->getJsonAs($studentUser, route('guru.scores.index'))->assertForbidden();
    }

    private function userWithRole(string $role): User
    {
        return User::factory()->create(['role' => $role]);
    }

    private function seedScoreInputSettings(): void
    {
        Setting::updateOrCreate(
            ['key' => 'tahun_ajaran_list'],
            ['value' => json_encode(['2023/2024'])]
        );
    }

    private function getAs(User $user, string $uri)
    {
        return $this->actingAs($user)->get($uri);
    }

    private function getJsonAs(User $user, string $uri)
    {
        return $this->actingAs($user)->getJson($uri);
    }

    private function postJsonAs(User $user, string $uri)
    {
        return $this->actingAs($user)->postJson($uri);
    }
}
