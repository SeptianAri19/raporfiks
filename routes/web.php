<?php

use App\Http\Controllers\Admin\ClassAssignmentController;
use App\Http\Controllers\Admin\ScoreController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\StudentController;
use App\Http\Controllers\Admin\StudentPlacementController;
use App\Http\Controllers\Admin\TeacherController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Guru\AssessmentController;
use App\Http\Controllers\Guru\CompletionStatusController;
use App\Http\Controllers\Guru\DashboardController as GuruDashboardController;
use App\Http\Controllers\Guru\FinalAssessmentController;
use App\Http\Controllers\Guru\GradeRecapController;
use App\Http\Controllers\Guru\HadistProgressController;
use App\Http\Controllers\Guru\TahfidzProgressController;
use App\Http\Controllers\Guru\TilawahProgressController;
use App\Http\Controllers\ReportRecapController;
use App\Http\Controllers\ReportVerificationController;
use App\Http\Controllers\Student\DashboardController as StudentDashboardController;
use App\Http\Controllers\Student\ReportPdfController;
use Illuminate\Support\Facades\Route;

// Redirect root (/) langsung ke halaman login
Route::get('/', function () {
    if (auth()->check() && auth()->user()->role === 'admin') {
        return redirect()->route('admin.students.index');
    }

    return redirect()->route('login');
});

// Authentication Routes (URL harus seragam di /login)
Route::get('/login', [AuthController::class, 'loginView'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Public Report Verification Routes
Route::get('/verify/guru/{uuid}', [ReportVerificationController::class, 'guru'])
    ->whereUuid('uuid')
    ->name('report-verifications.guru');
Route::get('/verify/wali-kelas/{uuid}', [ReportVerificationController::class, 'homeroom'])
    ->whereUuid('uuid')
    ->name('report-verifications.wali-kelas');
Route::get('/verify/kepala-madrasah/{uuid}', [ReportVerificationController::class, 'principal'])
    ->whereUuid('uuid')
    ->name('report-verifications.kepala-madrasah');

// Admin Routes
Route::middleware(['auth', 'role:admin'])->prefix('admin')->group(function () {
    Route::get('/dashboard', fn () => redirect()->route('admin.students.index'))->name('admin.dashboard');
    Route::get('students/template', [StudentController::class, 'template'])->name('admin.students.template');
    Route::post('students/import', [StudentController::class, 'import'])->name('admin.students.import');
    Route::get('students/accounts', [StudentController::class, 'exportAccounts'])->name('admin.students.accounts');
    Route::resource('students', StudentController::class)->only(['index', 'store', 'update', 'destroy'])->names('admin.students');
    Route::patch('teachers/{teacher}/password', [TeacherController::class, 'resetPassword'])->name('admin.teachers.password.update');
    Route::resource('teachers', TeacherController::class)->only(['index', 'store', 'update', 'destroy'])->names('admin.teachers');
    Route::get('student-placements/search/students', [StudentPlacementController::class, 'searchStudents'])->name('admin.student-placements.search-students');
    Route::get('student-placements/search/teachers', [StudentPlacementController::class, 'searchTeachers'])->name('admin.student-placements.search-teachers');
    Route::get('student-placements/search/classes', [StudentPlacementController::class, 'classes'])->name('admin.student-placements.classes');
    Route::resource('student-placements', StudentPlacementController::class)->only(['index', 'store', 'update', 'destroy'])->names('admin.student-placements');
    Route::get('/settings', [SettingController::class, 'index'])->name('admin.settings.index');
    Route::post('/settings', [SettingController::class, 'update'])->name('admin.settings.update');
    Route::post('/settings/academic-years', [SettingController::class, 'storeAcademicYear'])->name('admin.settings.academic-years.store');
    Route::put('/settings/academic-years/{academicPeriod}', [SettingController::class, 'updateAcademicYear'])->name('admin.settings.academic-years.update');
    Route::delete('/settings/academic-years/{academicPeriod}', [SettingController::class, 'destroyAcademicYear'])->name('admin.settings.academic-years.destroy');
    Route::post('/settings/classes', [ClassAssignmentController::class, 'store'])->name('admin.settings.classes.store');
    Route::put('/settings/classes/{class_assignment}', [ClassAssignmentController::class, 'update'])->name('admin.settings.classes.update');
    Route::delete('/settings/classes/{class_assignment}', [ClassAssignmentController::class, 'destroy'])->name('admin.settings.classes.destroy');
    Route::get('/rekap-rapor/{studentPlacement}', [ReportRecapController::class, 'show'])
        ->whereNumber('studentPlacement')
        ->name('admin.report-recaps.show');
    Route::get('/rekap-rapor/{studentPlacement}/preview', [ReportRecapController::class, 'preview'])
        ->whereNumber('studentPlacement')
        ->name('admin.report-recaps.preview');
});

// Guru Routes
Route::middleware(['auth', 'role:guru'])->prefix('guru')->name('guru.')->group(function () {
    Route::get('/dashboard', [GuruDashboardController::class, 'index'])->name('dashboard');
    Route::get('/status-kelengkapan', [CompletionStatusController::class, 'index'])
        ->name('completion-status.index');
    Route::get('/rekap-nilai', [GradeRecapController::class, 'index'])
        ->name('grade-recaps.index');
    Route::get('/penilaian', [AssessmentController::class, 'materials'])->name('assessments.materials');
    Route::get('/penilaian/{material}', [AssessmentController::class, 'students'])
        ->whereIn('material', ['tahfidz', 'tilawah', 'hadist'])
        ->name('assessments.students');
    Route::get('/penilaian/{material}/siswa/{studentPlacement}', [AssessmentController::class, 'show'])
        ->whereIn('material', ['tahfidz', 'tilawah', 'hadist'])
        ->whereNumber('studentPlacement')
        ->name('assessments.students.show');
    Route::get('/rekap-rapor/{studentPlacement}', [ReportRecapController::class, 'show'])
        ->whereNumber('studentPlacement')
        ->name('report-recaps.show');
    Route::get('/rekap-rapor/{studentPlacement}/preview', [ReportRecapController::class, 'preview'])
        ->whereNumber('studentPlacement')
        ->name('report-recaps.preview');
    Route::post('/penilaian/tahfidz/siswa/{studentPlacement}/perkembangan', [TahfidzProgressController::class, 'store'])
        ->whereNumber('studentPlacement')
        ->name('assessments.tahfidz-progress.store');
    Route::put('/penilaian/tahfidz/siswa/{studentPlacement}/perkembangan/{tahfidzProgressRecord}', [TahfidzProgressController::class, 'update'])
        ->whereNumber(['studentPlacement', 'tahfidzProgressRecord'])
        ->name('assessments.tahfidz-progress.update');
    Route::delete('/penilaian/tahfidz/siswa/{studentPlacement}/perkembangan/{tahfidzProgressRecord}', [TahfidzProgressController::class, 'destroy'])
        ->whereNumber(['studentPlacement', 'tahfidzProgressRecord'])
        ->name('assessments.tahfidz-progress.destroy');
    Route::post('/penilaian/tilawah/siswa/{studentPlacement}/perkembangan', [TilawahProgressController::class, 'store'])
        ->whereNumber('studentPlacement')
        ->name('assessments.tilawah-progress.store');
    Route::put('/penilaian/tilawah/siswa/{studentPlacement}/perkembangan/{tilawahProgressRecord}', [TilawahProgressController::class, 'update'])
        ->whereNumber(['studentPlacement', 'tilawahProgressRecord'])
        ->name('assessments.tilawah-progress.update');
    Route::delete('/penilaian/tilawah/siswa/{studentPlacement}/perkembangan/{tilawahProgressRecord}', [TilawahProgressController::class, 'destroy'])
        ->whereNumber(['studentPlacement', 'tilawahProgressRecord'])
        ->name('assessments.tilawah-progress.destroy');
    Route::post('/penilaian/tahfidz/siswa/{studentPlacement}/penilaian-akhir', [FinalAssessmentController::class, 'storeTahfidz'])
        ->whereNumber('studentPlacement')
        ->name('assessments.tahfidz-final-assessment.store');
    Route::put('/penilaian/tahfidz/siswa/{studentPlacement}/penilaian-akhir/{tahfidzFinalAssessmentRecord}', [FinalAssessmentController::class, 'updateTahfidz'])
        ->whereNumber(['studentPlacement', 'tahfidzFinalAssessmentRecord'])
        ->name('assessments.tahfidz-final-assessment.update');
    Route::delete('/penilaian/tahfidz/siswa/{studentPlacement}/penilaian-akhir/{tahfidzFinalAssessmentRecord}', [FinalAssessmentController::class, 'destroyTahfidz'])
        ->whereNumber(['studentPlacement', 'tahfidzFinalAssessmentRecord'])
        ->name('assessments.tahfidz-final-assessment.destroy');
    Route::post('/penilaian/tilawah/siswa/{studentPlacement}/penilaian-akhir', [FinalAssessmentController::class, 'storeTilawah'])
        ->whereNumber('studentPlacement')
        ->name('assessments.tilawah-final-assessment.store');
    Route::put('/penilaian/tilawah/siswa/{studentPlacement}/penilaian-akhir/{tilawahFinalAssessmentRecord}', [FinalAssessmentController::class, 'updateTilawah'])
        ->whereNumber(['studentPlacement', 'tilawahFinalAssessmentRecord'])
        ->name('assessments.tilawah-final-assessment.update');
    Route::delete('/penilaian/tilawah/siswa/{studentPlacement}/penilaian-akhir/{tilawahFinalAssessmentRecord}', [FinalAssessmentController::class, 'destroyTilawah'])
        ->whereNumber(['studentPlacement', 'tilawahFinalAssessmentRecord'])
        ->name('assessments.tilawah-final-assessment.destroy');
    Route::post('/penilaian/hadist/siswa/{studentPlacement}/perkembangan', [HadistProgressController::class, 'store'])
        ->whereNumber('studentPlacement')
        ->name('assessments.hadist-progress.store');
    Route::put('/penilaian/hadist/siswa/{studentPlacement}/perkembangan/{hadistProgressRecord}', [HadistProgressController::class, 'update'])
        ->whereNumber(['studentPlacement', 'hadistProgressRecord'])
        ->name('assessments.hadist-progress.update');
    Route::delete('/penilaian/hadist/siswa/{studentPlacement}/perkembangan/{hadistProgressRecord}', [HadistProgressController::class, 'destroy'])
        ->whereNumber(['studentPlacement', 'hadistProgressRecord'])
        ->name('assessments.hadist-progress.destroy');
    Route::post('/penilaian/hadist/siswa/{studentPlacement}/penilaian-akhir', [FinalAssessmentController::class, 'storeHadist'])
        ->whereNumber('studentPlacement')
        ->name('assessments.hadist-final-assessment.store');
    Route::put('/penilaian/hadist/siswa/{studentPlacement}/penilaian-akhir/{hadistFinalAssessmentRecord}', [FinalAssessmentController::class, 'updateHadist'])
        ->whereNumber(['studentPlacement', 'hadistFinalAssessmentRecord'])
        ->name('assessments.hadist-final-assessment.update');
    Route::delete('/penilaian/hadist/siswa/{studentPlacement}/penilaian-akhir/{hadistFinalAssessmentRecord}', [FinalAssessmentController::class, 'destroyHadist'])
        ->whereNumber(['studentPlacement', 'hadistFinalAssessmentRecord'])
        ->name('assessments.hadist-final-assessment.destroy');

    Route::get('scores', [ScoreController::class, 'index'])->name('scores.index');
    Route::post('scores', [ScoreController::class, 'store'])->name('scores.store');
});

// Student Routes
Route::middleware(['auth', 'role:student'])->prefix('student')->group(function () {
    Route::get('/dashboard', [StudentDashboardController::class, 'index'])->name('student.dashboard');
    Route::get('/reports', [StudentDashboardController::class, 'index'])->name('student.reports.index');
    Route::get('/rapor/{studentPlacement}', [StudentDashboardController::class, 'showRaport'])
        ->whereNumber('studentPlacement')
        ->name('student.raports.show');
    Route::get('/reports/{studentPlacement}/preview', [ReportPdfController::class, 'preview'])
        ->whereNumber('studentPlacement')
        ->name('student.raports.preview');
    Route::get('/reports/{studentPlacement}/download', [ReportPdfController::class, 'download'])
        ->whereNumber('studentPlacement')
        ->name('student.raports.download');
    Route::get('/raport/{year}/{semester}', [StudentDashboardController::class, 'legacyPreviewRaport'])
        ->name('student.raport.preview');
});
