<?php

namespace App\Services;

use App\Models\Setting;
use App\Models\StudentPlacement;
use App\Models\Teacher;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Storage;

class ReportDataService
{
    private const DEFAULT_SCHOOL_NAME = 'Madrasah Ibtidaiyah Muhammadiyah Al-Akbar Pandeyan';

    public function __construct(
        private readonly ReportPreviewDataBuilder $tableBuilder,
        private readonly ReportVerificationService $verificationService,
    ) {}

    public function placement(int $studentPlacement): StudentPlacement
    {
        return StudentPlacement::query()
            ->with([
                'academicPeriod',
                'classAssignment.homeroomTeacher',
                'student.user',
                'teachers.user',
                'tahfidzFinalAssessments' => fn (Relation $query) => $this->oldestFirstFinal($query),
                'tilawahFinalAssessments' => fn (Relation $query) => $this->oldestFirstFinal($query),
                'hadistFinalAssessments' => fn (Relation $query) => $this->oldestFirstHadistFinal($query),
            ])
            ->findOrFail($studentPlacement);
    }

    /**
     * @return array<string, mixed>
     */
    public function data(StudentPlacement $placement): array
    {
        $settings = Setting::query()->pluck('value', 'key')->all();

        return [
            'placement' => $placement,
            'tahfidzGroups' => $this->tableBuilder->buildTahfidz($placement->tahfidzFinalAssessments),
            'tilawahGroups' => $this->tableBuilder->buildTilawah($placement->tilawahFinalAssessments),
            'hadistGroups' => $this->tableBuilder->buildHadist($placement->hadistFinalAssessments),
            'signatories' => $this->signatories($placement, $settings),
            'verifications' => $this->verificationService->forPlacement($placement),
            'school' => [
                'name' => filled($settings['nama_sekolah'] ?? null)
                    ? $settings['nama_sekolah']
                    : self::DEFAULT_SCHOOL_NAME,
                'address' => $settings['alamat_sekolah'] ?? null,
                'phone' => $settings['telepon_sekolah'] ?? null,
                'email' => $settings['email_sekolah'] ?? null,
                'website' => $settings['website_sekolah'] ?? null,
                'logo_data_uri' => $this->logoDataUri($settings['logo_sekolah'] ?? null),
            ],
        ];
    }

    public function filename(StudentPlacement $placement): string
    {
        $components = [
            'rapor',
            $placement->student->nis,
            $placement->academicPeriod->academic_year,
            $placement->academicPeriod->semester,
            $placement->classAssignment->class_name,
        ];

        $filename = collect($components)
            ->map(function (mixed $component): string {
                $safe = preg_replace('/[^A-Za-z0-9]+/', '-', (string) $component) ?? '';

                return trim($safe, '-');
            })
            ->filter()
            ->implode('-');

        return ($filename !== '' ? $filename : 'rapor').'.pdf';
    }

    /**
     * @param  array<string, string|null>  $settings
     * @return array<string, mixed>
     */
    private function signatories(StudentPlacement $placement, array $settings): array
    {
        return [
            'teachers' => $placement->teachers
                ->map(fn (Teacher $teacher): array => [
                    'name' => $teacher->user->name,
                    'position' => filled($teacher->position) ? $teacher->position : 'Guru Pengampu',
                ])
                ->values(),
            'homeroom' => [
                'name' => $placement->classAssignment->homeroomTeacher?->name ?? 'Belum diatur',
                'position' => 'Wali Kelas',
            ],
            'principal' => [
                'name' => filled($settings['kepala_sekolah'] ?? null)
                    ? $settings['kepala_sekolah']
                    : 'Belum diatur',
                'nip' => $settings['nip_kepala_sekolah'] ?? null,
                'position' => 'Kepala Madrasah',
            ],
        ];
    }

    private function logoDataUri(?string $relativePath): ?string
    {
        if (blank($relativePath) || ! Storage::disk('public')->exists($relativePath)) {
            return null;
        }

        $extension = strtolower(pathinfo($relativePath, PATHINFO_EXTENSION));
        $mimeType = match ($extension) {
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            default => null,
        };

        if ($mimeType === null) {
            return null;
        }

        return 'data:'.$mimeType.';base64,'.base64_encode(
            Storage::disk('public')->get($relativePath),
        );
    }

    private function oldestFirstFinal(Relation $query): void
    {
        $query
            ->with(['teacher.user', 'progressRecord'])
            ->orderBy('assessment_date')
            ->orderBy('created_at')
            ->orderBy('id');
    }

    private function oldestFirstHadistFinal(Relation $query): void
    {
        $query
            ->with(['teacher.user'])
            ->orderBy('assessment_date')
            ->orderBy('created_at')
            ->orderBy('id');
    }
}
