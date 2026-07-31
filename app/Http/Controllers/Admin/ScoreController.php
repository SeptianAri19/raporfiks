<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AssessmentAchievement;
use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\Student;
use App\Models\StudentPlacement;
use App\Models\TahfidzScore;
use App\Models\TajwidScore;
use App\Models\TilawahScore;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Throwable;

class ScoreController extends Controller
{
    public function index(Request $request): View
    {
        $teacher = $request->user()->teacher;
        $studentQuery = Student::query()
            ->with('user')
            ->when(
                $teacher !== null,
                fn ($students) => $students->whereHas(
                    'placements.teachers',
                    fn ($teachers) => $teachers->whereKey($teacher->id),
                ),
                fn ($students) => $students->whereRaw('1 = 0'),
            );

        $students = (clone $studentQuery)->orderBy('nis')->get();
        $settings = Setting::pluck('value', 'key')->toArray();
        $scoredStudentIds = TahfidzScore::select('student_id')->distinct()
            ->union(TilawahScore::select('student_id')->distinct())
            ->pluck('student_id');
        $scoredStudents = (clone $studentQuery)->whereIn('id', $scoredStudentIds)->get();
        $taList = json_decode($settings['tahun_ajaran_list'] ?? '[]', true) ?: [];
        $achievementOptions = AssessmentAchievement::formOptions();

        return view('admin.scores.index', compact(
            'students',
            'settings',
            'scoredStudents',
            'taList',
            'achievementOptions',
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $achievementValues = AssessmentAchievement::values();

        $validated = $request->validate([
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'academic_year' => ['required', 'string', 'max:20'],
            'semester' => ['required', 'in:Ganjil,Genap'],
            'tahfidz' => ['nullable', 'array', 'max:100'],
            'tahfidz.*.month_year' => ['nullable', 'string', 'max:20'],
            'tahfidz.*.juz' => ['nullable', 'string', 'max:10'],
            'tahfidz.*.surah' => ['nullable', 'string', 'max:255'],
            'tahfidz.*.nilai_harian' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'tahfidz.*.prestasi_harian' => ['nullable', Rule::in($achievementValues)],
            'tahfidz.*.nilai_uts' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'tahfidz.*.prestasi_uts' => ['nullable', Rule::in($achievementValues)],
            'tilawah' => ['nullable', 'array', 'max:100'],
            'tilawah.*.juz' => ['nullable', 'string', 'max:10'],
            'tilawah.*.surah' => ['nullable', 'string', 'max:255'],
            'tilawah.*.kelancaran_nh' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'tilawah.*.kelancaran_ph' => ['nullable', Rule::in($achievementValues)],
            'tilawah.*.kelancaran_nuts' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'tilawah.*.kelancaran_puts' => ['nullable', Rule::in($achievementValues)],
            'tilawah.*.tajwid_nh' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'tilawah.*.tajwid_ph' => ['nullable', Rule::in($achievementValues)],
            'tilawah.*.tajwid_nuts' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'tilawah.*.tajwid_puts' => ['nullable', Rule::in($achievementValues)],
            'tilawah.*.makhroj_nh' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'tilawah.*.makhroj_ph' => ['nullable', Rule::in($achievementValues)],
            'tilawah.*.makhroj_nuts' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'tilawah.*.makhroj_puts' => ['nullable', Rule::in($achievementValues)],
            'tajwid_khusus' => ['nullable', 'array'],
            'tajwid_khusus.nilai_harian' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'tajwid_khusus.prestasi_harian' => ['nullable', Rule::in($achievementValues)],
            'tajwid_khusus.nilai_uts' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'tajwid_khusus.prestasi_uts' => ['nullable', Rule::in($achievementValues)],
        ]);

        $this->authorizeStudent($request, $validated);

        try {
            DB::transaction(function () use ($validated): void {
                foreach ($validated['tahfidz'] ?? [] as $score) {
                    if (empty($score['month_year']) || empty($score['juz'])) {
                        continue;
                    }

                    TahfidzScore::create([
                        'student_id' => $validated['student_id'],
                        'academic_year' => $validated['academic_year'],
                        'semester' => $validated['semester'],
                        'month_year' => $score['month_year'],
                        'juz' => $score['juz'],
                        'surah' => $score['surah'] ?? null,
                        'nilai_harian' => $score['nilai_harian'] ?? null,
                        'prestasi_harian' => $score['prestasi_harian'] ?? null,
                        'nilai_uts' => $score['nilai_uts'] ?? null,
                        'prestasi_uts' => $score['prestasi_uts'] ?? null,
                    ]);
                }

                foreach ($validated['tilawah'] ?? [] as $score) {
                    if (empty($score['juz'])) {
                        continue;
                    }

                    TilawahScore::create([
                        'student_id' => $validated['student_id'],
                        'academic_year' => $validated['academic_year'],
                        'semester' => $validated['semester'],
                        'juz' => $score['juz'],
                        'surah' => $score['surah'] ?? null,
                        'kelancaran_nh' => $score['kelancaran_nh'] ?? null,
                        'kelancaran_ph' => $score['kelancaran_ph'] ?? null,
                        'kelancaran_nuts' => $score['kelancaran_nuts'] ?? null,
                        'kelancaran_puts' => $score['kelancaran_puts'] ?? null,
                        'tajwid_nh' => $score['tajwid_nh'] ?? null,
                        'tajwid_ph' => $score['tajwid_ph'] ?? null,
                        'tajwid_nuts' => $score['tajwid_nuts'] ?? null,
                        'tajwid_puts' => $score['tajwid_puts'] ?? null,
                        'makhroj_nh' => $score['makhroj_nh'] ?? null,
                        'makhroj_ph' => $score['makhroj_ph'] ?? null,
                        'makhroj_nuts' => $score['makhroj_nuts'] ?? null,
                        'makhroj_puts' => $score['makhroj_puts'] ?? null,
                    ]);
                }

                $tajwid = $validated['tajwid_khusus'] ?? [];
                if (! empty($tajwid['nilai_harian']) || ! empty($tajwid['nilai_uts'])) {
                    TajwidScore::create([
                        'student_id' => $validated['student_id'],
                        'academic_year' => $validated['academic_year'],
                        'semester' => $validated['semester'],
                        'materi' => 'Metode UMMI Materi Ghorib',
                        'nilai_harian' => $tajwid['nilai_harian'] ?? null,
                        'prestasi_harian' => $tajwid['prestasi_harian'] ?? null,
                        'nilai_uts' => $tajwid['nilai_uts'] ?? null,
                        'prestasi_uts' => $tajwid['prestasi_uts'] ?? null,
                    ]);
                }
            });
        } catch (Throwable $exception) {
            report($exception);

            return back()->withErrors([
                'error' => 'Gagal menyimpan nilai. Silakan coba lagi.',
            ])->withInput();
        }

        return redirect()->route('guru.scores.index')
            ->with('success', 'Nilai berhasil disimpan secara utuh.');
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function authorizeStudent(Request $request, array $validated): void
    {
        $teacher = $request->user()->teacher()->firstOrFail();
        $isAssigned = StudentPlacement::query()
            ->where('student_id', $validated['student_id'])
            ->whereHas('teachers', fn ($teachers) => $teachers->whereKey($teacher->id))
            ->whereHas('academicPeriod', fn ($periods) => $periods
                ->where('academic_year', $validated['academic_year'])
                ->where('semester', $validated['semester']))
            ->exists();

        abort_unless($isAssigned, 403);
    }
}
