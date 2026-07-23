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
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StudentReportPdfTest extends TestCase
{
    use RefreshDatabase;

    private StudentPlacement $placement;

    private Student $student;

    private Teacher $teacher;

    protected function setUp(): void
    {
        parent::setUp();

        $studentUser = User::factory()->create([
            'name' => 'Ahmad PDF',
            'email' => 'ahmad.pdf@example.test',
            'role' => 'student',
        ]);
        $this->student = Student::create([
            'user_id' => $studentUser->id,
            'nis' => 'NIS/PDF 01',
            'class' => 'LAMA',
        ]);
        $teacherUser = User::factory()->create(['name' => 'Ustaz PDF', 'role' => 'guru']);
        $this->teacher = Teacher::create([
            'user_id' => $teacherUser->id,
            'employee_number' => 'PDF-01',
            'position' => 'Guru Pengampu',
        ]);
        $period = AcademicPeriod::create([
            'academic_year' => '2026/2027',
            'semester' => 'Ganjil',
            'is_active' => true,
        ]);
        $class = ClassAssignment::create([
            'academic_period_id' => $period->id,
            'class_name' => 'VII A',
            'homeroom_teacher_id' => $teacherUser->id,
        ]);
        $this->placement = StudentPlacement::create([
            'student_id' => $this->student->id,
            'academic_period_id' => $period->id,
            'class_assignment_id' => $class->id,
            'class' => $class->class_name,
            'academic_year' => $period->academic_year,
            'semester' => $period->semester,
        ]);
        $this->placement->teachers()->attach($this->teacher->id);
    }

    public function test_preview_is_inline_pdf_and_empty_report_is_safe(): void
    {
        $response = $this->actingAs($this->student->user)
            ->get(route('student.raports.preview', $this->placement->id));

        $response
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertHeader('cache-control');
        $this->assertStringStartsWith('%PDF-', $response->getContent());
        $this->assertStringContainsString('inline', $response->headers->get('content-disposition'));
        $this->assertStringContainsString('private', $response->headers->get('cache-control'));
        $this->assertStringContainsString('no-store', $response->headers->get('cache-control'));
        $this->assertStringContainsString(
            'rapor-NIS-PDF-01-2026-2027-Ganjil-VII-A.pdf',
            $response->headers->get('content-disposition'),
        );

        $service = app(ReportDataService::class);
        $this->assertSame('reports.pdf', ReportPdfService::VIEW);
        $html = view(ReportPdfService::VIEW, $service->data($service->placement($this->placement->id)))->render();
        $this->assertStringContainsString('Madrasah Ibtidaiyah Muhammadiyah Al-Akbar Pandeyan', $html);
        $this->assertStringNotContainsString('LARAVEL', strtoupper($html));
    }

    public function test_download_is_pdf_attachment_with_sanitized_filename(): void
    {
        $response = $this->actingAs($this->student->user)
            ->get(route('student.raports.download', $this->placement->id));

        $response
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertHeader('cache-control');
        $this->assertStringStartsWith('%PDF-', $response->getContent());
        $this->assertStringContainsString('attachment', $response->headers->get('content-disposition'));
        $this->assertStringContainsString('no-store', $response->headers->get('cache-control'));
        $this->assertStringContainsString(
            'rapor-NIS-PDF-01-2026-2027-Ganjil-VII-A.pdf',
            $response->headers->get('content-disposition'),
        );
    }

    public function test_teacher_and_student_render_identical_tables_for_the_same_placement(): void
    {
        $tahfidz = TahfidzProgressRecord::create([
            'student_placement_id' => $this->placement->id,
            'teacher_id' => $this->teacher->id,
            'category' => TahfidzProgressRecord::CATEGORY_PROGRESS,
            'assessment_date' => '2026-05-10',
            'juz' => 'Juz 30',
            'surah_or_description' => 'Al-Ikhlas - Al-Falaq',
            'daily_achievement_category' => AssessmentAchievement::JayyidJiddan->value,
        ]);
        TahfidzFinalAssessment::create([
            'tahfidz_progress_record_id' => $tahfidz->id,
            'student_placement_id' => $this->placement->id,
            'teacher_id' => $this->teacher->id,
            'final_achievement_category' => AssessmentAchievement::Mumtaz->value,
        ]);
        $tilawah = TilawahProgressRecord::create([
            'student_placement_id' => $this->placement->id,
            'teacher_id' => $this->teacher->id,
            'category' => TilawahProgressRecord::CATEGORY_PROGRESS,
            'assessment_date' => '2026-05-11',
            'juz' => 'Juz 30',
            'surah_or_description' => 'Al-Baqarah ayat 25 - Al-Imron ayat 123',
            'fluency_achievement_category' => AssessmentAchievement::Mumtaz->value,
            'tajwid_achievement_category' => AssessmentAchievement::Mumtaz->value,
            'makhraj_achievement_category' => AssessmentAchievement::JayyidJiddan->value,
        ]);
        TilawahFinalAssessment::create([
            'tilawah_progress_record_id' => $tilawah->id,
            'student_placement_id' => $this->placement->id,
            'teacher_id' => $this->teacher->id,
            'fluency_final_achievement_category' => AssessmentAchievement::JayyidJiddan->value,
            'tajwid_final_achievement_category' => AssessmentAchievement::JayyidJiddan->value,
            'makhraj_final_achievement_category' => AssessmentAchievement::Mumtaz->value,
        ]);

        $studentPreview = $this->actingAs($this->student->user)
            ->get(route('student.raports.preview', $this->placement->id));
        $teacherPreview = $this->actingAs($this->teacher->user)
            ->get(route('guru.report-recaps.preview', $this->placement->id));

        $studentPreview->assertOk()->assertHeader('content-type', 'application/pdf');
        $teacherPreview->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertSame(
            $teacherPreview->headers->get('content-disposition'),
            $studentPreview->headers->get('content-disposition'),
        );
        $normalizePdfMetadata = static function (string $pdf): string {
            $pdf = preg_replace('/\/(CreationDate|ModDate) \(D:[^)]+\)/', '/$1 (normalized)', $pdf);

            return preg_replace('/\/ID\[<[^>]+><[^>]+>\]/', '/ID[normalized]', $pdf);
        };
        $this->assertSame(
            $normalizePdfMetadata($teacherPreview->getContent()),
            $normalizePdfMetadata($studentPreview->getContent()),
        );

        $service = app(ReportDataService::class);
        $html = view(ReportPdfService::VIEW, $service->data($service->placement($this->placement->id)))->render();
        $this->assertSame(2, substr_count($html, 'data-report-table='));
        $this->assertSame(2, substr_count($html, '<col style="width: 7%">'));
        $this->assertSame(2, substr_count($html, '<col style="width: 61%">'));
        $this->assertSame(4, substr_count($html, '<col style="width: 16%">'));
        $this->assertStringContainsString(".assessment-report-number-column {\n        width: 7%;", $html);
        $this->assertStringContainsString(".assessment-report-competency-column {\n        width: 61%;", $html);
        $this->assertStringContainsString(".assessment-report-achievement-column {\n        width: 16%;", $html);
        $this->assertStringNotContainsString('colspan="4"', $html);
        $this->assertStringContainsString('Kelancaran', $html);
        $this->assertStringContainsString('Tajwid', $html);
        $this->assertStringContainsString('Makhraj', $html);

        $dompdf = app(ReportPdfService::class)->document(
            $service->data($service->placement($this->placement->id)),
        )->getDomPDF();
        $renderedWidths = [];
        $dompdf->setCallbacks([[
            'event' => 'end_frame',
            'f' => static function ($frame) use (&$renderedWidths): void {
                $node = $frame->get_node();
                if (! $node instanceof \DOMElement) {
                    return;
                }

                foreach ([
                    'assessment-report-number-column' => 'number',
                    'assessment-report-competency-column' => 'competency',
                    'assessment-report-achievement-column' => 'achievement',
                ] as $className => $key) {
                    $classes = ' '.$node->getAttribute('class').' ';
                    if (! isset($renderedWidths[$key]) && str_contains($classes, ' '.$className.' ')) {
                        $renderedWidths[$key] = $frame->get_border_box()['w'];
                    }
                }
            },
        ]]);
        $dompdf->render();

        $this->assertSame(['number', 'competency', 'achievement'], array_keys($renderedWidths));

        $renderedTableWidth = $renderedWidths['number']
            + $renderedWidths['competency']
            + (2 * $renderedWidths['achievement']);
        $this->assertEqualsWithDelta(0.07, $renderedWidths['number'] / $renderedTableWidth, 0.005);
        $this->assertEqualsWithDelta(0.61, $renderedWidths['competency'] / $renderedTableWidth, 0.005);
        $this->assertEqualsWithDelta(0.16, $renderedWidths['achievement'] / $renderedTableWidth, 0.005);
    }

    public function test_pdf_data_uses_settings_local_logo_arabic_and_direct_final_relation(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put(
            'school/logo.png',
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII='),
        );
        foreach ([
            'nama_sekolah' => 'Madrasah Uji PDF',
            'alamat_sekolah' => 'Jalan Pengujian 1',
            'telepon_sekolah' => '0271-123456',
            'email_sekolah' => 'madrasah@example.test',
            'website_sekolah' => 'madrasah.example.test',
            'logo_sekolah' => 'school/logo.png',
            'kepala_sekolah' => 'Kepala Uji',
            'nip_kepala_sekolah' => '123456789',
        ] as $key => $value) {
            Setting::create(compact('key', 'value'));
        }
        $progress = TahfidzProgressRecord::create([
            'student_placement_id' => $this->placement->id,
            'teacher_id' => $this->teacher->id,
            'category' => TahfidzProgressRecord::CATEGORY_PROGRESS,
            'assessment_date' => '2026-07-20',
            'juz' => 'Juz 30',
            'surah_or_description' => 'An-Naba',
            'daily_score' => 88,
            'daily_achievement' => 'ممتاز',
            'daily_achievement_category' => AssessmentAchievement::Mumtaz->value,
        ]);
        TahfidzFinalAssessment::create([
            'tahfidz_progress_record_id' => $progress->id,
            'student_placement_id' => $this->placement->id,
            'teacher_id' => $this->teacher->id,
            'final_score' => 94,
            'final_achievement' => 'جيد جدا',
            'final_achievement_category' => AssessmentAchievement::JayyidJiddan->value,
        ]);

        $service = app(ReportDataService::class);
        $data = $service->data($service->placement($this->placement->id));
        $html = view(ReportPdfService::VIEW, $data)->render();
        $htmlWithoutEmbeddedImages = preg_replace(
            '/data:image\/(?:png|svg\+xml);base64,[^"]+/',
            '',
            $html,
        );
        $tahfidzRow = $data['tahfidzGroups'][0]['rows'][0];

        $this->assertStringContainsString('Madrasah Uji PDF', $html);
        $this->assertStringContainsString('Jalan Pengujian 1', $html);
        $this->assertStringContainsString('0271-123456', $html);
        $this->assertStringContainsString('madrasah@example.test', $html);
        $this->assertStringContainsString('data:image/png;base64,', $html);
        $this->assertStringContainsString('Ahmad PDF', $html);
        $this->assertStringContainsString('NIS/PDF 01', $html);
        $this->assertStringContainsString('2026/2027', $html);
        $this->assertStringContainsString('VII A', $html);
        $this->assertStringContainsString('Ustaz PDF', $html);
        $this->assertStringContainsString('Kepala Uji', $html);
        $this->assertStringContainsString('Guru Pengampu', $html);
        $this->assertStringContainsString('Wali Kelas', $html);
        $this->assertStringContainsString('Kepala Madrasah', $html);
        $this->assertSame(AssessmentAchievement::Mumtaz->arabic(), $tahfidzRow['daily_achievement']);
        $this->assertSame(AssessmentAchievement::JayyidJiddan->arabic(), $tahfidzRow['final_achievement']);
        $this->assertStringContainsString(PdfArabicText::display(AssessmentAchievement::Mumtaz->arabic()), $html);
        $this->assertStringContainsString(PdfArabicText::display(AssessmentAchievement::JayyidJiddan->arabic()), $html);
        foreach (['mumtaz', 'jayyid_jiddan', 'jayyid', 'maqbul', 'Mumtaz', 'Jayyid', 'Maqbul'] as $forbidden) {
            $this->assertStringNotContainsString($forbidden, $htmlWithoutEmbeddedImages);
        }
        $this->assertStringNotContainsString('(90', $htmlWithoutEmbeddedImages);
        $this->assertStringNotContainsString('88', $htmlWithoutEmbeddedImages);
        $this->assertStringNotContainsString('94', $htmlWithoutEmbeddedImages);
        $this->assertStringNotContainsString('Nilai Harian', $html);
        $this->assertStringNotContainsString('Nilai Akhir', $html);
        $this->assertStringNotContainsString('window.print', $html);
        $this->assertStringNotContainsString('https://cdn.', $html);
        $this->assertStringNotContainsString('Portal Siswa', $html);
        $this->assertStringNotContainsString('layout dashboard', $html);
        $this->assertSame(1, substr_count($html, 'data-report-document'));
        $this->assertSame(2, substr_count($html, 'data-report-table='));
        $this->assertSame(2, substr_count($html, 'class="assessment-report-header"'));
        $this->assertSame(8, substr_count($html, '<th>'));
        $this->assertStringContainsString('<th>NO</th>', $html);
        $this->assertStringContainsString('<th>KOMPETENSI DASAR</th>', $html);
        $this->assertStringContainsString('background-color: #d9d9d9', $html);
        $this->assertStringContainsString('border-collapse: collapse', $html);
        $this->assertStringContainsString('table-layout: fixed', $html);
        $this->assertSame(2, substr_count($html, 'class="report-table assessment-report-table"'));
        $this->assertSame(2, substr_count($html, '<col style="width: 7%">'));
        $this->assertSame(2, substr_count($html, '<col style="width: 61%">'));
        $this->assertSame(4, substr_count($html, '<col style="width: 16%">'));
        $this->assertSame(2, substr_count($html, 'font-size: 10pt'));
        $this->assertSame(2, substr_count($html, 'font-size: 12pt'));
        $this->assertStringContainsString('padding: 5px 8px', $html);
        $this->assertStringNotContainsString('min-width: 680px', $html);
        $this->assertStringNotContainsString('table-layout: auto', $html);
        $this->assertStringNotContainsString('colspan="4"', $html);
        $this->assertStringNotContainsString('width: 25%', $html);
        $this->assertStringContainsString('margin-top: 32px', $html);
        $this->assertStringContainsString('margin-bottom: 1.5mm', $html);
        $this->assertSame(3, substr_count($html, 'class="report-signature-qr"'));
        $this->assertStringContainsString('width: 16mm', $html);
        $this->assertStringNotContainsString('report-signature-space', $html);
        $this->assertStringNotContainsString('min-height: 11mm', $html);
        $this->assertStringNotContainsString('height: 17mm', $html);
        $this->assertStringContainsString('direction: rtl', $html);
        $this->assertStringContainsString('unicode-bidi: embed', $html);
        $this->assertStringContainsString('size: A4 portrait', $html);
        $this->assertStringContainsString('margin: 12mm 11mm 13mm', $html);

        $font = Pdf::loadView(ReportPdfService::VIEW, $data)
            ->getDomPDF()
            ->getFontMetrics()
            ->getFont('DejaVu Sans');
        $this->assertNotNull($font);

        $this->actingAs($this->student->user)
            ->get(route('student.raports.preview', $this->placement->id))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_fixed_arabic_labels_are_shaped_in_visual_order_for_dompdf(): void
    {
        foreach (AssessmentAchievement::cases() as $achievement) {
            $logical = $achievement->arabic();
            $visual = PdfArabicText::display($logical);

            preg_match_all('/\P{M}\p{M}*/u', $visual, $matches);
            $restored = normalizer_normalize(
                implode('', array_reverse($matches[0])),
                \Normalizer::FORM_KC,
            );

            $this->assertNotSame($logical, $visual);
            $this->assertSame($logical, $restored);
            $this->assertStringNotContainsString("\u{FFFD}", $visual);
        }

        $this->assertSame('-', PdfArabicText::display('-'));
    }

    public function test_student_cannot_preview_or_download_another_students_placement(): void
    {
        $otherUser = User::factory()->create(['role' => 'student']);
        Student::create([
            'user_id' => $otherUser->id,
            'nis' => 'OTHER-01',
            'class' => 'LAMA',
        ]);

        $this->actingAs($otherUser)
            ->get(route('student.raports.preview', $this->placement->id))
            ->assertNotFound();
        $this->actingAs($otherUser)
            ->get(route('student.raports.download', $this->placement->id))
            ->assertNotFound();
    }

    public function test_pdf_routes_reject_non_student_roles_and_guests(): void
    {
        $this->get(route('student.raports.preview', $this->placement->id))
            ->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create(['role' => 'guru']))
            ->getJson(route('student.raports.preview', $this->placement->id))
            ->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->getJson(route('student.raports.download', $this->placement->id))
            ->assertForbidden();
    }

    public function test_admin_can_store_school_header_settings_and_local_logo(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->post(route('admin.settings.update'), [
                'kepala_sekolah' => 'Kepala Madrasah',
                'nama_sekolah' => 'Madrasah Pengujian',
                'alamat_sekolah' => 'Alamat Pengujian',
                'telepon_sekolah' => '0271-000',
                'email_sekolah' => 'sekolah@example.test',
                'website_sekolah' => 'sekolah.example.test',
                'logo_sekolah' => UploadedFile::fake()->image('logo.png', 80, 80),
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('settings', [
            'key' => 'nama_sekolah',
            'value' => 'Madrasah Pengujian',
        ]);
        $logoPath = Setting::query()->where('key', 'logo_sekolah')->value('value');
        $this->assertNotNull($logoPath);
        Storage::disk('public')->assertExists($logoPath);
    }
}
