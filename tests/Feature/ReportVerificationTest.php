<?php

namespace Tests\Feature;

use App\Models\AcademicPeriod;
use App\Models\ClassAssignment;
use App\Models\ReportVerification;
use App\Models\Setting;
use App\Models\Student;
use App\Models\StudentPlacement;
use App\Models\TahfidzProgressRecord;
use App\Models\Teacher;
use App\Models\User;
use App\Services\ReportDataService;
use App\Services\ReportPdfService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ReportVerificationTest extends TestCase
{
    use RefreshDatabase;

    private StudentPlacement $placement;

    private Teacher $teacher;

    protected function setUp(): void
    {
        parent::setUp();

        $studentUser = User::factory()->create([
            'name' => 'Siswa Verifikasi',
            'role' => 'student',
        ]);
        $student = Student::create([
            'user_id' => $studentUser->id,
            'nis' => 'NIS-VERIFY-01',
            'class' => 'Kelas Lama',
        ]);
        $teacherUser = User::factory()->create([
            'name' => 'Ustaz Verifikasi',
            'role' => 'guru',
        ]);
        $this->teacher = Teacher::create([
            'user_id' => $teacherUser->id,
            'employee_number' => 'VERIFY-01',
            'position' => 'Guru Pengampu',
        ]);
        $homeroom = User::factory()->create([
            'name' => 'Ustazah Wali Verifikasi',
            'role' => 'guru',
        ]);
        $period = AcademicPeriod::create([
            'academic_year' => '2026/2027',
            'semester' => 'Genap',
            'is_active' => true,
        ]);
        $class = ClassAssignment::create([
            'academic_period_id' => $period->id,
            'class_name' => 'VI Verifikasi',
            'homeroom_teacher_id' => $homeroom->id,
        ]);
        $this->placement = StudentPlacement::create([
            'student_id' => $student->id,
            'academic_period_id' => $period->id,
            'class_assignment_id' => $class->id,
            'class' => $class->class_name,
            'academic_year' => $period->academic_year,
            'semester' => $period->semester,
        ]);
        $this->placement->teachers()->attach($this->teacher->id);

        Setting::create(['key' => 'kepala_sekolah', 'value' => 'Dr. Kepala Verifikasi']);
        TahfidzProgressRecord::create([
            'student_placement_id' => $this->placement->id,
            'teacher_id' => $this->teacher->id,
            'category' => TahfidzProgressRecord::CATEGORY_PROGRESS,
            'assessment_date' => '2026-07-21',
            'juz' => 'Juz Rahasia',
            'surah_or_description' => 'NILAI_RAPOR_TIDAK_BOLEH_TAMPIL',
            'daily_achievement_category' => 'mumtaz',
        ]);
    }

    public function test_report_has_three_stable_role_specific_uuid_and_qr_codes(): void
    {
        $reportData = app(ReportDataService::class);
        $data = $reportData->data($reportData->placement($this->placement->id));
        $records = ReportVerification::query()
            ->where('student_placement_id', $this->placement->id)
            ->orderBy('role')
            ->get();

        $this->assertCount(3, $records);
        $this->assertEqualsCanonicalizing(ReportVerification::ROLES, $records->pluck('role')->all());
        $this->assertCount(3, $records->pluck('uuid')->unique());
        foreach ($records as $record) {
            $this->assertTrue(Str::isUuid($record->uuid));
        }

        $uuids = $records->pluck('uuid', 'role')->all();
        $dataAgain = $reportData->data($reportData->placement($this->placement->id));
        $this->assertSame($uuids, ReportVerification::query()
            ->where('student_placement_id', $this->placement->id)
            ->pluck('uuid', 'role')
            ->all());
        $this->assertCount(3, ReportVerification::query()
            ->where('student_placement_id', $this->placement->id)
            ->get());

        $html = view(ReportPdfService::VIEW, $data)->render();
        $this->assertSame(3, substr_count($html, 'class="report-signature-qr"'));
        $this->assertSame(3, substr_count($html, 'data:image/svg+xml;base64,'));
        $this->assertCount(3, collect($data['verifications'])->pluck('qr_data_uri')->unique());
        $routeNames = [
            ReportVerification::ROLE_GURU => 'report-verifications.guru',
            ReportVerification::ROLE_HOMEROOM => 'report-verifications.wali-kelas',
            ReportVerification::ROLE_PRINCIPAL => 'report-verifications.kepala-madrasah',
        ];
        foreach ($data['verifications'] as $role => $verification) {
            $this->assertSame($uuids[$role], $verification['uuid']);
            $this->assertSame(
                route($routeNames[$role], ['uuid' => $uuids[$role]]),
                $verification['url'],
            );
            $this->assertStringContainsString(
                '<svg ',
                base64_decode(str_replace('data:image/svg+xml;base64,', '', $verification['qr_data_uri'])),
            );
        }
        $this->assertSame(
            collect($data['verifications'])->pluck('uuid')->all(),
            collect($dataAgain['verifications'])->pluck('uuid')->all(),
        );

        $response = $this->actingAs($this->placement->student->user)
            ->get(route('student.raports.preview', $this->placement->id));
        $response->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $response->getContent());
    }

    public function test_verification_routes_are_public_role_specific_and_show_minimal_information(): void
    {
        $reportData = app(ReportDataService::class);
        $data = $reportData->data($reportData->placement($this->placement->id));
        $expectations = [
            ReportVerification::ROLE_GURU => [
                'route' => 'report-verifications.guru',
                'label' => 'Guru Pengampu',
                'signatory' => 'Ustaz Verifikasi',
            ],
            ReportVerification::ROLE_HOMEROOM => [
                'route' => 'report-verifications.wali-kelas',
                'label' => 'Wali Kelas',
                'signatory' => 'Ustazah Wali Verifikasi',
            ],
            ReportVerification::ROLE_PRINCIPAL => [
                'route' => 'report-verifications.kepala-madrasah',
                'label' => 'Kepala Madrasah',
                'signatory' => 'Dr. Kepala Verifikasi',
            ],
        ];

        auth()->logout();
        foreach ($expectations as $role => $expectation) {
            $response = $this->get(route($expectation['route'], [
                'uuid' => $data['verifications'][$role]['uuid'],
            ]));

            $response
                ->assertOk()
                ->assertSeeText('VERIFIKASI RAPOR')
                ->assertSeeText('Terverifikasi')
                ->assertSeeText($expectation['label'])
                ->assertSeeText('Siswa Verifikasi')
                ->assertSeeText('NIS-VERIFY-01')
                ->assertSeeText('VI Verifikasi')
                ->assertSeeText('Genap')
                ->assertSeeText('2026/2027')
                ->assertSeeText($expectation['signatory'])
                ->assertSeeText('Dokumen ini tercatat dan terverifikasi pada sistem e-Rapor madrasah.')
                ->assertDontSeeText('NILAI_RAPOR_TIDAK_BOLEH_TAMPIL');
        }

        $guruUuid = $data['verifications'][ReportVerification::ROLE_GURU]['uuid'];
        $this->get(route('report-verifications.wali-kelas', ['uuid' => $guruUuid]))
            ->assertNotFound();
        $this->get(route('report-verifications.guru', ['uuid' => (string) Str::uuid()]))
            ->assertNotFound();
        $this->get('/verify/guru/bukan-uuid')
            ->assertNotFound();
    }
}
