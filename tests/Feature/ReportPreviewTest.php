<?php

namespace Tests\Feature;

use App\Enums\AssessmentAchievement;
use App\Models\AcademicPeriod;
use App\Models\ClassAssignment;
use App\Models\Setting;
use App\Models\Student;
use App\Models\StudentPlacement;
use App\Models\TahfidzFinalAssessment;
use App\Models\TahfidzProgressRecord;
use App\Models\Teacher;
use App\Models\TilawahFinalAssessment;
use App\Models\TilawahProgressRecord;
use App\Models\User;
use App\Services\ReportDataService;
use App\Services\ReportPdfService;
use App\Support\PdfArabicText;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class ReportPreviewTest extends TestCase
{
    use RefreshDatabase;

    private AcademicPeriod $period;

    private StudentPlacement $placement;

    private StudentPlacement $otherPlacement;

    private Teacher $teacher;

    private Teacher $otherTeacher;

    protected function setUp(): void
    {
        parent::setUp();

        AcademicPeriod::create([
            'academic_year' => '2026/2027',
            'semester' => 'Ganjil',
            'is_active' => true,
        ]);
        $this->period = AcademicPeriod::create([
            'academic_year' => '2025/2026',
            'semester' => 'Genap',
            'is_active' => false,
        ]);
        $this->teacher = $this->createTeacher('Ustaz Pengampu', 'PRV-01', 'Guru Al-Quran');
        $this->otherTeacher = $this->createTeacher('Guru Tidak Terkait', 'PRV-02', 'Guru Tahfidz');
        $homeroom = User::factory()->create(['name' => 'Ustazah Wali Preview', 'role' => 'guru']);

        $class = ClassAssignment::create([
            'academic_period_id' => $this->period->id,
            'class_name' => 'V-A Preview',
            'homeroom_teacher_id' => $homeroom->id,
        ]);
        $otherClass = ClassAssignment::create([
            'academic_period_id' => $this->period->id,
            'class_name' => 'V-B Lain',
            'homeroom_teacher_id' => $this->otherTeacher->user_id,
        ]);

        $this->placement = $this->createPlacement($class, $this->teacher, 'Fatimah Zahra', 'NIS-PREVIEW');
        $this->otherPlacement = $this->createPlacement($otherClass, $this->otherTeacher, 'Siswa Placement Lain', 'NIS-LAIN');
    }

    public function test_teacher_preview_uses_the_shared_pdf_template(): void
    {
        Setting::create(['key' => 'kepala_sekolah', 'value' => 'Kepala Madrasah Preview']);

        $response = $this->actingAs($this->teacher->user)
            ->get($this->guruPreviewUrl());

        $response
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertHeader('cache-control');
        $this->assertStringStartsWith('%PDF-', $response->getContent());
        $this->assertStringContainsString('inline', $response->headers->get('content-disposition'));
        $this->assertStringContainsString('no-store', $response->headers->get('cache-control'));
        $this->assertSame('reports.pdf', ReportPdfService::VIEW);

        $html = $this->reportHtml();
        foreach ([
            'Fatimah Zahra',
            'NIS-PREVIEW',
            'V-A Preview',
            '2025/2026',
            'Genap',
            'MATERI TAHFIDZ',
            'MATERI TILAWAH',
            'Ustaz Pengampu',
            'Ustazah Wali Preview',
            'Kepala Madrasah Preview',
        ] as $expected) {
            $this->assertStringContainsString($expected, $html);
        }
        $this->assertStringNotContainsString('2026/2027', $html);
        $this->assertStringNotContainsString('window.print', $html);
        $this->assertSame(1, substr_count($html, 'data-report-document'));
        $this->assertSame(2, substr_count($html, 'class="assessment-report-header"'));
        $this->assertStringContainsString('background-color: #d9d9d9', $html);
        $this->assertStringContainsString('<th>NO</th>', $html);

        $this->actingAs($this->teacher->user)
            ->get(route('guru.report-recaps.show', ['studentPlacement' => $this->placement->id]))
            ->assertOk()
            ->assertSeeText('Preview Rapor')
            ->assertSee($this->guruPreviewUrl(), false);
    }

    public function test_tahfidz_uses_direct_final_relation_and_keeps_progress_order(): void
    {
        $first = $this->createTahfidz([
            'assessment_date' => '2026-01-03',
            'juz' => 'Juz 28',
            'surah_or_description' => 'Juz 28 — Q.S At-Talaq – Al-Munafiqun',
            'daily_achievement_category' => 'mumtaz',
        ]);
        $this->createTahfidzFinal($first, 88, 'جيد جدا');
        $this->createTahfidz([
            'assessment_date' => '2026-01-05',
            'juz' => 'Juz 28',
            'surah_or_description' => 'Q.S At-Talaq – Al-Munafiqun',
            'daily_achievement_category' => 'jayyid_jiddan',
        ]);
        $this->createTahfidz([
            'assessment_date' => '2026-01-04',
            'juz' => 'Juz 27',
            'surah_or_description' => 'Q.S Adz-Dzariyat',
            'daily_achievement_category' => 'jayyid',
        ]);
        $february = $this->createTahfidz([
            'assessment_date' => '2026-02-01',
            'juz' => 'Juz 29',
            'surah_or_description' => 'Q.S Al-Mulk',
            'daily_achievement_category' => 'jayyid_jiddan',
        ]);
        $this->createTahfidzFinal($february, 90, 'Akhir Februari');
        $this->createTahfidz([
            'student_placement_id' => $this->otherPlacement->id,
            'teacher_id' => $this->otherTeacher->id,
            'surah_or_description' => 'TIDAK BOLEH MASUK PREVIEW',
        ]);

        $response = $this->actingAs($this->teacher->user)->get($this->guruPreviewUrl());
        $response->assertOk()->assertHeader('content-type', 'application/pdf');
        $response = TestResponse::fromBaseResponse(response($this->reportHtml()));

        $response
            ->assertOk()
            ->assertSeeText('Bulan Januari 2026')
            ->assertSeeText('Bulan Februari 2026')
            ->assertSeeText('Juz 28 (Q.S At-Talaq – Al-Munafiqun)')
            ->assertDontSeeText('Juz 28 (Juz 28')
            ->assertSeeText('ممتاز')
            ->assertSeeText('جيد جداً')
            ->assertDontSeeText('TIDAK BOLEH MASUK PREVIEW');

        $groups = $this->reportData()['tahfidzGroups'];

        $this->assertCount(2, $groups);
        $this->assertCount(3, $groups[0]['rows']);
        $this->assertSame('ممتاز', $groups[0]['rows'][0]['daily_achievement']);
        $this->assertSame('جيد جداً', $groups[0]['rows'][0]['final_achievement']);
        $this->assertSame('Juz 27 (Q.S Adz-Dzariyat)', $groups[0]['rows'][1]['competency']);
        $this->assertSame('جيد جداً', $groups[0]['rows'][2]['daily_achievement']);
        $this->assertSame('-', $groups[0]['rows'][2]['final_achievement']);
        $this->assertCount(1, $groups[1]['rows']);
        $this->assertSame('جيد جداً', $groups[1]['rows'][0]['daily_achievement']);
        $this->assertSame('ممتاز', $groups[1]['rows'][0]['final_achievement']);
        $this->assertSame([1, 2, 3, 4], collect($groups)->pluck('rows')->flatten(1)->pluck('number')->all());
    }

    public function test_tilawah_uses_each_progress_final_relation_and_restarts_component_numbers(): void
    {
        $first = $this->createTilawah([
            'assessment_date' => '2026-03-01',
            'juz' => 'Tilawah Juz 3',
            'surah_or_description' => 'Q.S Al-Baqarah ayat 253 – Ali Imran ayat 15',
            'fluency_achievement_category' => 'jayyid_jiddan',
            'tajwid_achievement_category' => 'jayyid',
            'makhraj_achievement_category' => 'maqbul',
        ]);
        $this->createTilawahFinal($first, 90, 91, 92);
        $second = $this->createTilawah([
            'assessment_date' => '2026-03-03',
            'juz' => 'Juz 3',
            'surah_or_description' => 'Q.S Al-Baqarah ayat 253 – Ali Imran ayat 15',
            'fluency_achievement_category' => 'jayyid_jiddan',
            'tajwid_achievement_category' => 'jayyid_jiddan',
            'makhraj_achievement_category' => 'jayyid_jiddan',
        ]);
        $this->createTilawahFinal($second, 93, 94, 95);
        $this->createTilawah([
            'assessment_date' => '2026-03-04',
            'juz' => 'Juz 4',
            'surah_or_description' => 'Q.S Ali Imran',
            'fluency_achievement_category' => 'jayyid',
            'tajwid_achievement_category' => 'jayyid',
            'makhraj_achievement_category' => 'jayyid',
        ]);

        $response = $this->actingAs($this->teacher->user)->get($this->guruPreviewUrl());
        $response->assertOk()->assertHeader('content-type', 'application/pdf');
        $response = TestResponse::fromBaseResponse(response($this->reportHtml()));

        $response
            ->assertOk()
            ->assertSeeText('Tilawah Juz 3 (Q.S Al-Baqarah ayat 253 – Ali Imran ayat 15)')
            ->assertSeeText('Kelancaran')
            ->assertSeeText('Tajwid')
            ->assertSeeText('Makhraj')
            ->assertSeeText('ممتاز')
            ->assertSeeText('جيد جداً')
            ->assertSeeText('مقبول');

        $groups = $this->reportData()['tilawahGroups'];

        $this->assertCount(3, $groups);
        $this->assertCount(3, $groups[0]['rows']);
        $this->assertSame(['Kelancaran', 'Tajwid', 'Makhraj'], collect($groups[0]['rows'])->pluck('component')->all());
        $this->assertSame('جيد جداً', $groups[0]['rows'][0]['daily_achievement']);
        $this->assertSame('ممتاز', $groups[0]['rows'][0]['final_achievement']);
        $this->assertCount(3, $groups[1]['rows']);
        $this->assertSame('جيد جداً', $groups[1]['rows'][0]['daily_achievement']);
        $this->assertSame('ممتاز', $groups[1]['rows'][0]['final_achievement']);
        $this->assertCount(3, $groups[2]['rows']);
        $this->assertSame('جيد', $groups[2]['rows'][0]['daily_achievement']);
        $this->assertSame('-', $groups[2]['rows'][0]['final_achievement']);
        $this->assertSame(
            [1, 2, 3, 1, 2, 3, 1, 2, 3],
            collect($groups)->pluck('rows')->flatten(1)->pluck('number')->all(),
        );

        $content = $this->reportHtml();
        $this->assertSame(2, substr_count($content, 'data-report-table='));
        $this->assertSame(8, substr_count($content, '<th>'));
        $this->assertStringContainsString('border-collapse: collapse', $content);
        $this->assertSame(2, substr_count($content, 'class="assessment-report-header"'));

        $tahfidzTable = strpos($content, 'data-report-table="tahfidz"');
        $tilawahTable = strpos($content, 'data-report-table="tilawah"');
        $this->assertIsInt($tahfidzTable);
        $this->assertIsInt($tilawahTable);
        $this->assertStringNotContainsString(
            '|',
            strip_tags(substr($content, $tahfidzTable, $tilawahTable - $tahfidzTable)),
        );
    }

    public function test_preview_authorization_and_missing_signatories_are_safe(): void
    {
        $this->actingAs($this->teacher->user)
            ->get($this->guruPreviewUrl())
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->actingAs($this->otherTeacher->user)
            ->get($this->guruPreviewUrl())
            ->assertForbidden();

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)
            ->get(route('admin.report-recaps.preview', ['studentPlacement' => $this->placement->id]))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $student = User::factory()->create(['role' => 'student']);
        $this->actingAs($student)
            ->getJson($this->guruPreviewUrl())
            ->assertForbidden();
    }

    public function test_student_report_detail_uses_direct_progress_final_relations(): void
    {
        $progress = $this->createTahfidz([
            'assessment_date' => '2026-04-01',
            'juz' => 'Juz PDF',
            'surah_or_description' => 'Kompetensi dari placement',
            'daily_achievement_category' => 'jayyid',
        ]);
        $this->createTahfidzFinal($progress, 96, 'Akhir PDF Terhubung');
        $this->createTahfidz([
            'category' => TahfidzProgressRecord::CATEGORY_FINAL,
            'surah_or_description' => 'LEGACY TIDAK MASUK PDF',
        ]);

        $response = $this->actingAs($this->placement->student->user)
            ->get(route('student.raports.show', [
                'studentPlacement' => $this->placement->id,
            ]));

        $response
            ->assertOk()
            ->assertSeeText('Juz PDF (Kompetensi dari placement)')
            ->assertSeeText('جيد')
            ->assertSeeText('ممتاز')
            ->assertDontSeeText('LEGACY TIDAK MASUK PDF');

        $this->assertSame('ممتاز', $response->viewData('tahfidzGroups')[0]['rows'][0]['final_achievement']);
    }

    private function createTeacher(string $name, string $employeeNumber, string $position): Teacher
    {
        $user = User::factory()->create(['name' => $name, 'role' => 'guru']);

        return Teacher::create([
            'user_id' => $user->id,
            'employee_number' => $employeeNumber,
            'position' => $position,
        ]);
    }

    private function createPlacement(
        ClassAssignment $class,
        Teacher $teacher,
        string $studentName,
        string $nis,
    ): StudentPlacement {
        $studentUser = User::factory()->create(['name' => $studentName, 'role' => 'student']);
        $student = Student::create([
            'user_id' => $studentUser->id,
            'nis' => $nis,
            'class' => 'KELAS-LAMA',
        ]);
        $placement = StudentPlacement::create([
            'student_id' => $student->id,
            'academic_period_id' => $class->academic_period_id,
            'class_assignment_id' => $class->id,
            'class' => $class->class_name,
            'academic_year' => $this->period->academic_year,
            'semester' => $this->period->semester,
        ]);
        $placement->teachers()->attach($teacher->id);

        return $placement;
    }

    private function createTahfidz(array $overrides = []): TahfidzProgressRecord
    {
        return TahfidzProgressRecord::create(array_merge([
            'student_placement_id' => $this->placement->id,
            'teacher_id' => $this->teacher->id,
            'category' => TahfidzProgressRecord::CATEGORY_PROGRESS,
            'assessment_date' => '2026-01-01',
            'juz' => 'Juz 30',
            'surah_or_description' => 'Q.S An-Naba',
            'daily_achievement_category' => 'jayyid_jiddan',
        ], $overrides));
    }

    private function createTilawah(array $overrides = []): TilawahProgressRecord
    {
        return TilawahProgressRecord::create(array_merge([
            'student_placement_id' => $this->placement->id,
            'teacher_id' => $this->teacher->id,
            'category' => TilawahProgressRecord::CATEGORY_PROGRESS,
            'assessment_date' => '2026-03-01',
            'juz' => 'Juz 2',
            'surah_or_description' => 'Q.S Al-Baqarah',
            'fluency_achievement_category' => 'jayyid_jiddan',
            'tajwid_achievement_category' => 'jayyid',
            'makhraj_achievement_category' => 'maqbul',
        ], $overrides));
    }

    private function createTahfidzFinal(
        TahfidzProgressRecord $progress,
        int $score,
        string $achievement,
    ): TahfidzFinalAssessment {
        return TahfidzFinalAssessment::create([
            'tahfidz_progress_record_id' => $progress->id,
            'student_placement_id' => $progress->student_placement_id,
            'teacher_id' => $progress->teacher_id,
            'final_achievement_category' => AssessmentAchievement::fromLegacy(null, $score)?->value,
        ]);
    }

    private function createTilawahFinal(
        TilawahProgressRecord $progress,
        int $fluency,
        int $tajwid,
        int $makhraj,
    ): TilawahFinalAssessment {
        return TilawahFinalAssessment::create([
            'tilawah_progress_record_id' => $progress->id,
            'student_placement_id' => $progress->student_placement_id,
            'teacher_id' => $progress->teacher_id,
            'fluency_final_achievement_category' => AssessmentAchievement::fromLegacy(null, $fluency)?->value,
            'tajwid_final_achievement_category' => AssessmentAchievement::fromLegacy(null, $tajwid)?->value,
            'makhraj_final_achievement_category' => AssessmentAchievement::fromLegacy(null, $makhraj)?->value,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function reportData(): array
    {
        $service = app(ReportDataService::class);

        return $service->data($service->placement($this->placement->id));
    }

    private function reportHtml(): string
    {
        $html = view(ReportPdfService::VIEW, $this->reportData())->render();

        foreach (AssessmentAchievement::cases() as $achievement) {
            $logical = $achievement->arabic();
            $html = str_replace(PdfArabicText::display($logical), $logical, $html);
        }

        return $html;
    }

    private function guruPreviewUrl(): string
    {
        return route('guru.report-recaps.preview', ['studentPlacement' => $this->placement->id]);
    }
}
