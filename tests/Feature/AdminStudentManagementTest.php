<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Models\User;
use App\Services\StudentCredentialService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Tests\TestCase;

class AdminStudentManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_student_with_generated_login(): void
    {
        $this->actingAs($this->admin())->post(route('admin.students.store'), $this->payload())
            ->assertRedirect(route('admin.students.index'));

        $student = Student::with('user')->where('nis', '240015')->firstOrFail();
        $this->assertSame('240015@mimalakbarpandeyan.sch.id', $student->user->email);
        $this->assertSame('student', $student->user->role);
        $initialPassword = app(StudentCredentialService::class)->initialPassword('240015');
        $this->assertTrue(Hash::check($initialPassword, $student->user->password));
        $this->assertFalse(Hash::check('240015', $student->user->password));
        $this->assertNotSame('240015', $student->user->password);
    }

    public function test_nis_change_resets_login_but_other_change_keeps_password(): void
    {
        $student = $this->student();
        $oldHash = $student->user->password;

        $this->actingAs($this->admin())->put(route('admin.students.update', $student), $this->payload([
            'name' => 'Nama Baru',
        ]))->assertRedirect();
        $this->assertSame($oldHash, $student->user->fresh()->password);

        $this->put(route('admin.students.update', $student), $this->payload(['nis' => '240016']))->assertRedirect();
        $student->refresh();
        $this->assertSame('240016@mimalakbarpandeyan.sch.id', $student->user->email);
        $this->assertTrue(Hash::check(
            app(StudentCredentialService::class)->initialPassword('240016'),
            $student->user->password,
        ));
        $this->assertFalse(Hash::check('240016', $student->user->password));
    }

    public function test_duplicate_nis_and_generated_login_email_are_rejected(): void
    {
        $this->student();

        $this->actingAs($this->admin())->post(route('admin.students.store'), $this->payload())
            ->assertSessionHasErrors('nis');

        User::factory()->create(['email' => '240016@mimalakbarpandeyan.sch.id']);
        $this->post(route('admin.students.store'), $this->payload(['nis' => '240016']))
            ->assertSessionHasErrors('nis');
    }

    public function test_search_and_delete_work(): void
    {
        $student = $this->student();
        $this->actingAs($this->admin())->get(route('admin.students.index', ['search' => '240015@']))
            ->assertOk()->assertSee('Siswa Test');

        $userId = $student->user_id;
        $this->delete(route('admin.students.destroy', $student))->assertRedirect();
        $this->assertDatabaseMissing('students', ['id' => $student->id]);
        $this->assertDatabaseMissing('users', ['id' => $userId]);
    }

    public function test_non_admin_is_denied(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'student']))
            ->getJson(route('admin.students.index'))->assertForbidden();
    }

    public function test_valid_import_succeeds_and_duplicate_row_is_reported(): void
    {
        $file = $this->excelFile([
            ['Nama Siswa', 'NIS'],
            ['Siswa Satu', '250001'],
            ['Siswa Duplikat', '250001'],
        ]);

        $this->actingAs($this->admin())->post(route('admin.students.import'), ['file' => $file])
            ->assertRedirect(route('admin.students.index'))
            ->assertSessionHas('success', 'Import selesai: 1 berhasil, 1 gagal.');

        $this->assertDatabaseHas('students', ['nis' => '250001']);
        $this->assertDatabaseCount('students', 1);
    }

    public function test_invalid_import_file_is_rejected(): void
    {
        $file = UploadedFile::fake()->create('siswa.txt', 10, 'text/plain');
        $this->actingAs($this->admin())->post(route('admin.students.import'), ['file' => $file])
            ->assertSessionHasErrors('file');
    }

    public function test_export_contains_derived_credentials_not_password_hash(): void
    {
        $student = $this->student();
        $response = $this->actingAs($this->admin())->get(route('admin.students.accounts'));
        $response->assertOk();
        $baseResponse = $response->baseResponse;
        $this->assertInstanceOf(BinaryFileResponse::class, $baseResponse);

        $rows = IOFactory::load($baseResponse->getFile()->getPathname())->getActiveSheet()->toArray();
        $this->assertSame('240015@mimalakbarpandeyan.sch.id', $rows[1][2]);
        $this->assertSame(
            app(StudentCredentialService::class)->initialPassword('240015'),
            $rows[1][3],
        );
        $this->assertStringNotContainsString($student->user->password, json_encode($rows));
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function student(): Student
    {
        $user = User::factory()->create([
            'name' => 'Siswa Test',
            'email' => '240015@mimalakbarpandeyan.sch.id',
            'password' => app(StudentCredentialService::class)->initialPassword('240015'),
            'role' => 'student',
        ]);

        return Student::create([
            'user_id' => $user->id,
            'nis' => '240015',
            'class' => '',
        ]);
    }

    private function payload(array $overrides = []): array
    {
        return array_merge(['name' => 'Siswa Test', 'nis' => '240015'], $overrides);
    }

    private function excelFile(array $rows): UploadedFile
    {
        $spreadsheet = new Spreadsheet;
        $spreadsheet->getActiveSheet()->fromArray($rows);
        $path = tempnam(sys_get_temp_dir(), 'student-import-').'.xlsx';
        (new Xlsx($spreadsheet))->save($path);

        return new UploadedFile($path, 'siswa.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
    }
}
