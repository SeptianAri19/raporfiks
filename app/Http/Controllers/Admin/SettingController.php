<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicPeriod;
use App\Models\ClassAssignment;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SettingController extends Controller
{
    public function index()
    {
        $settings = Setting::pluck('value', 'key')->toArray();
        $periods = AcademicPeriod::query()
            ->orderByDesc('academic_year')
            ->orderByRaw("CASE WHEN semester = 'Ganjil' THEN 0 ELSE 1 END")
            ->get();
        $academicYears = $periods->pluck('academic_year')->unique()->values();
        $academicYearRecords = $periods
            ->groupBy('academic_year')
            ->map(fn ($yearPeriods, string $academicYear): array => [
                'id' => $yearPeriods->first()->id,
                'academic_year' => $academicYear,
            ])
            ->values();
        $classAssignments = ClassAssignment::query()
            ->with(['academicPeriod', 'homeroomTeacher'])
            ->orderByDesc('academic_period_id')
            ->orderBy('class_name')
            ->get();
        $teachers = User::where('role', 'guru')->orderBy('name')->get();

        return view('admin.settings.index', compact(
            'settings',
            'periods',
            'academicYears',
            'academicYearRecords',
            'classAssignments',
            'teachers',
        ));
    }

    public function storeAcademicYear(Request $request)
    {
        $academicYear = $this->validatedAcademicYear($request);

        DB::transaction(function () use ($academicYear): void {
            foreach (['Ganjil', 'Genap'] as $semester) {
                AcademicPeriod::create([
                    'academic_year' => $academicYear,
                    'semester' => $semester,
                ]);
            }

            $this->syncAcademicYearSetting();
        });

        return back()->with('success', 'Tahun ajaran berhasil ditambahkan.');
    }

    public function updateAcademicYear(Request $request, AcademicPeriod $academicPeriod)
    {
        $currentAcademicYear = $academicPeriod->academic_year;
        $academicYear = $this->validatedAcademicYear($request, $currentAcademicYear);

        if ($academicYear !== $currentAcademicYear && $this->academicYearIsUsed($currentAcademicYear)) {
            return back()
                ->withInput()
                ->withErrors(['academic_year' => 'Tahun ajaran tidak dapat diubah karena sudah digunakan.']);
        }

        DB::transaction(function () use ($currentAcademicYear, $academicYear): void {
            AcademicPeriod::query()
                ->where('academic_year', $currentAcademicYear)
                ->update(['academic_year' => $academicYear]);

            foreach (['Ganjil', 'Genap'] as $semester) {
                AcademicPeriod::firstOrCreate([
                    'academic_year' => $academicYear,
                    'semester' => $semester,
                ]);
            }

            $this->syncAcademicYearSetting();
        });

        return back()->with('success', 'Tahun ajaran berhasil diperbarui.');
    }

    public function destroyAcademicYear(AcademicPeriod $academicPeriod)
    {
        $academicYear = $academicPeriod->academic_year;

        if ($this->academicYearIsUsed($academicYear)) {
            return back()->withErrors([
                'academic_year' => 'Tahun ajaran tidak dapat dihapus karena sudah digunakan.',
            ]);
        }

        DB::transaction(function () use ($academicYear): void {
            AcademicPeriod::query()->where('academic_year', $academicYear)->delete();
            $this->syncAcademicYearSetting();
        });

        return back()->with('success', 'Tahun ajaran berhasil dihapus.');
    }

    public function update(Request $request)
    {
        $request->validate([
            'active_period_id' => 'nullable|exists:academic_periods,id',
            'report_date' => 'nullable|date',
            'kepala_sekolah' => 'required|string',
            'nip_kepala_sekolah' => 'nullable|string',
            'nama_sekolah' => 'nullable|string|max:150',
            'alamat_sekolah' => 'nullable|string|max:500',
            'telepon_sekolah' => 'nullable|string|max:50',
            'email_sekolah' => 'nullable|email|max:150',
            'website_sekolah' => 'nullable|string|max:150',
            'logo_sekolah' => 'nullable|image|mimes:png,jpg,jpeg|max:2048',
        ]);

        try {
            DB::beginTransaction();

            if ($request->filled('active_period_id')) {
                AcademicPeriod::where('is_active', true)->update(['is_active' => false]);
                AcademicPeriod::whereKey($request->active_period_id)->update([
                    'is_active' => true,
                    'report_date' => $request->input('report_date') ?: null,
                ]);
            } elseif ($request->has('report_date')) {
                AcademicPeriod::where('is_active', true)->update([
                    'report_date' => $request->input('report_date') ?: null,
                ]);
            }

            // Simpan data pejabat
            Setting::updateOrCreate(['key' => 'kepala_sekolah'], ['value' => $request->kepala_sekolah]);
            Setting::updateOrCreate(['key' => 'nip_kepala_sekolah'], ['value' => $request->nip_kepala_sekolah]);

            foreach (['nama_sekolah', 'alamat_sekolah', 'telepon_sekolah', 'email_sekolah', 'website_sekolah'] as $key) {
                Setting::updateOrCreate(['key' => $key], ['value' => $request->input($key)]);
            }

            if ($request->hasFile('logo_sekolah')) {
                Setting::updateOrCreate(
                    ['key' => 'logo_sekolah'],
                    ['value' => $request->file('logo_sekolah')->store('school', 'public')],
                );
            }

            DB::commit();

            return back()->with('success', 'Master Data berhasil diperbarui.');
        } catch (\Throwable $exception) {
            DB::rollBack();
            report($exception);

            return back()->withErrors(['error' => 'Gagal menyimpan pengaturan. Silakan coba lagi.']);
        }
    }

    private function validatedAcademicYear(Request $request, ?string $currentAcademicYear = null): string
    {
        $validated = $request->validate([
            'academic_year' => [
                'bail',
                'required',
                'string',
                'regex:/^\d{4}\/\d{4}$/',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (! preg_match('/^(\d{4})\/(\d{4})$/', (string) $value, $years)) {
                        return;
                    }

                    if ((int) $years[2] !== (int) $years[1] + 1) {
                        $fail('Tahun kedua harus satu angka lebih besar dari tahun pertama.');
                    }
                },
                function (string $attribute, mixed $value, \Closure $fail) use ($currentAcademicYear): void {
                    if ($value === $currentAcademicYear) {
                        return;
                    }

                    if (AcademicPeriod::query()->where('academic_year', $value)->exists()) {
                        $fail('Tahun ajaran tersebut sudah tersedia.');
                    }
                },
            ],
        ], [
            'academic_year.required' => 'Tahun ajaran wajib diisi.',
            'academic_year.regex' => 'Format tahun ajaran harus YYYY/YYYY, contoh 2025/2026.',
        ]);

        return $validated['academic_year'];
    }

    private function academicYearIsUsed(string $academicYear): bool
    {
        return AcademicPeriod::query()
            ->where('academic_year', $academicYear)
            ->where(function ($periods): void {
                $periods
                    ->where('is_active', true)
                    ->orWhereHas('placements')
                    ->orWhereHas('classAssignments');
            })
            ->exists();
    }

    private function syncAcademicYearSetting(): void
    {
        $years = AcademicPeriod::query()
            ->select('academic_year')
            ->distinct()
            ->orderBy('academic_year')
            ->pluck('academic_year')
            ->values()
            ->all();

        Setting::updateOrCreate(
            ['key' => 'tahun_ajaran_list'],
            ['value' => json_encode($years)],
        );
    }
}
