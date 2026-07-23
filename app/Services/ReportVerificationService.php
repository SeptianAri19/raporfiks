<?php

namespace App\Services;

use App\Models\ReportVerification;
use App\Models\Setting;
use App\Models\StudentPlacement;
use Illuminate\Support\Str;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class ReportVerificationService
{
    /**
     * @return array<string, array{uuid: string, url: string, qr_data_uri: string}>
     */
    public function forPlacement(StudentPlacement $placement): array
    {
        $now = now();
        $rows = collect(ReportVerification::ROLES)
            ->map(fn (string $role): array => [
                'student_placement_id' => $placement->id,
                'role' => $role,
                'uuid' => (string) Str::uuid(),
                'created_at' => $now,
                'updated_at' => $now,
            ])
            ->all();

        ReportVerification::query()->insertOrIgnore($rows);

        return ReportVerification::query()
            ->where('student_placement_id', $placement->id)
            ->whereIn('role', ReportVerification::ROLES)
            ->get()
            ->keyBy('role')
            ->map(function (ReportVerification $verification): array {
                $url = route($this->routeName($verification->role), ['uuid' => $verification->uuid]);
                $svg = (string) QrCode::format('svg')
                    ->size(160)
                    ->margin(0)
                    ->errorCorrection('M')
                    ->generate($url);

                return [
                    'uuid' => $verification->uuid,
                    'url' => $url,
                    'qr_data_uri' => 'data:image/svg+xml;base64,'.base64_encode($svg),
                ];
            })
            ->all();
    }

    public function findForRole(string $role, string $uuid): ReportVerification
    {
        abort_unless(in_array($role, ReportVerification::ROLES, true) && Str::isUuid($uuid), 404);

        return ReportVerification::query()
            ->with([
                'studentPlacement.academicPeriod',
                'studentPlacement.classAssignment.homeroomTeacher',
                'studentPlacement.student.user',
                'studentPlacement.teachers.user',
            ])
            ->where('role', $role)
            ->where('uuid', $uuid)
            ->firstOrFail();
    }

    /**
     * @return array<string, mixed>
     */
    public function pageData(ReportVerification $verification): array
    {
        $placement = $verification->studentPlacement;
        $role = $verification->role;

        return [
            'verification' => $verification,
            'placement' => $placement,
            'roleLabel' => $this->roleLabel($role),
            'signatoryLabel' => $this->signatoryLabel($role),
            'signatoryName' => $this->signatoryName($verification),
            'description' => $this->description(),
        ];
    }

    private function routeName(string $role): string
    {
        return match ($role) {
            ReportVerification::ROLE_GURU => 'report-verifications.guru',
            ReportVerification::ROLE_HOMEROOM => 'report-verifications.wali-kelas',
            ReportVerification::ROLE_PRINCIPAL => 'report-verifications.kepala-madrasah',
        };
    }

    private function roleLabel(string $role): string
    {
        return match ($role) {
            ReportVerification::ROLE_GURU => 'Guru Pengampu',
            ReportVerification::ROLE_HOMEROOM => 'Wali Kelas',
            ReportVerification::ROLE_PRINCIPAL => 'Kepala Madrasah',
        };
    }

    private function signatoryLabel(string $role): string
    {
        return match ($role) {
            ReportVerification::ROLE_GURU => 'Nama Guru Pengampu',
            ReportVerification::ROLE_HOMEROOM => 'Nama Wali Kelas',
            ReportVerification::ROLE_PRINCIPAL => 'Nama Kepala Madrasah',
        };
    }

    private function signatoryName(ReportVerification $verification): string
    {
        $placement = $verification->studentPlacement;

        return match ($verification->role) {
            ReportVerification::ROLE_GURU => $placement->teachers
                ->pluck('user.name')
                ->filter()
                ->implode(', ') ?: 'Belum diatur',
            ReportVerification::ROLE_HOMEROOM => $placement->classAssignment
                ->homeroomTeacher?->name ?? 'Belum diatur',
            ReportVerification::ROLE_PRINCIPAL => Setting::query()
                ->where('key', 'kepala_sekolah')
                ->value('value') ?: 'Belum diatur',
        };
    }

    private function description(): string
    {
        return 'Dokumen ini tercatat dan terverifikasi pada sistem e-Rapor madrasah.';
    }
}
