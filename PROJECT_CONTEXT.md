# PROJECT CONTEXT — Sistem e-Raport Tahfidz & Tilawah (MIM Al-Akbar Pandeyan)

Dokumen ini adalah referensi arsitektur, struktur kode, alur bisnis, dan skema database hasil audit menyeluruh proyek **e-Tahfidz / e-Raport Tahfidz & Tilawah MIM Al-Akbar Pandeyan**. Dokumen ini wajib dibaca sebelum merencanakan atau mengeksekusi setiap revisi fitur.

---

## 1. Tech Stack & Lingkungan

- **Nama Proyek:** `mim-al-akbar/e-raport` — Sistem e-Raport Tahfidz dan Tilawah MIM Al-Akbar Pandeyan.
- **PHP:** `^8.3` (lokal terpasang PHP `8.5.13`).
- **Framework Backend:** Laravel `^13.8` (`laravel/framework`).
- **Library Backend Utama (`composer.json`):**
  - `barryvdh/laravel-dompdf` (`^3.1`): Generasi dokumen PDF e-Raport.
  - `phpoffice/phpspreadsheet` (`^5.9`): Import data siswa & export template/akun siswa berbasis Excel.
  - `simplesoftwareio/simple-qrcode` (`^4.2`): Generasi QR Code untuk verifikasi keaslian tanda tangan rapor (Guru, Wali Kelas, Kepala Madrasah).
  - `laravel/tinker` (`^3.0`): REPL interaktif.
- **Dev & Testing Tools (`composer.json`):** `phpunit/phpunit` (`^12.5.12`), `laravel/pint` (`^1.27`), `laravel/pail`, `laravel/pao`, `mockery/mockery`, `fakerphp/faker`, `nunomaduro/collision`.
- **Frontend & Build Tools (`package.json`):**
  - **Blade Templates** (Server-Side Rendered, tanpa Livewire/Inertia/SPA).
  - **Tailwind CSS v4** (`tailwindcss ^4.0.0`, `@tailwindcss/vite ^4.0.0`, `@tailwindcss/forms ^0.5.11`).
  - **Vite** (`vite ^8.0.0`, `laravel-vite-plugin ^3.1`).
  - `concurrently ^9.0.1` untuk menjalankan dev server secara paralel.
- **Database:** SQLite (lokal `database/database.sqlite`) / MySQL/MariaDB di produksi (migrasi mendukung keduanya secara defensif).

---

## 2. Arsitektur & Pola Kode

- **Pola Arsitektur:** Laravel MVC standar dengan pemisahan logika bisnis kompleks ke dalam **Service Layer** (`app/Services/`), **Form Request Validation** (`app/Http/Requests/`), **Enum** (`app/Enums/`), dan **Support Helpers** (`app/Support/`).
- **Rendering:** Full Blade SSR (`resources/views/`) dengan layout terpisah per role (`layouts/app.blade.php` untuk Admin, `layouts/guru.blade.php` untuk Guru, `layouts/student.blade.php` untuk Siswa).
- **Sistem Autentikasi:** Session-based authentication standar Laravel (`AuthController`) dengan URL seragam `/login` (dilindungi `throttle:5,1` pada `POST /login`) dan `/logout`.
- **Pembagian Hak Akses (Role-Based Access Control):**
  - Dikelola melalui kolom `users.role` (`enum`: `'admin'`, `'guru'`, `'student'`) dan middleware kustom `RoleMiddleware` (alias `role` di `bootstrap/app.php`).
  - **`admin`**: Manajemen master data siswa (termasuk import Excel & export akun), guru, penempatan siswa (`student_placements`), pengaturan madrasah, periode akademik (`academic_periods`), kelas & wali kelas (`class_assignments`), serta melihat/preview rekap rapor.
  - **`guru`**: Dashboard guru, pemantauan status kelengkapan penilaian, rekap nilai, input/edit/hapus **Perkembangan** dan **Penilaian Akhir** untuk materi **Tahfidz** dan **Tilawah** bagi siswa yang diampu, serta melihat/preview rekap rapor.
  - **`student`**: Dashboard siswa, daftar rapor per periode penempatan, melihat detail rapor online, preview PDF, dan unduh PDF e-Raport.
  - **Publik (Tanpa Login):** Halaman verifikasi keaslian rapor melalui scan QR Code (`/verify/guru/{uuid}`, `/verify/wali-kelas/{uuid}`, `/verify/kepala-madrasah/{uuid}`).
- **Sistem Predikat / Capaian (`AssessmentAchievement` Enum):**
  - Menggunakan 5 kategori predikat berbahasa Arab: `ممتاز` (Mumtaz), `جيد جدا` (Jayyid Jiddan), `جيد` (Jayyid), `مقبول` (Maqbul), dan `ناقص` (Naqish — menggantikan `راسب`).
  - Mendukung konversi dari skor numerik legacy dan teks Arab untuk PDF (`App\Support\PdfArabicText`).

---

## 3. Peta Struktur Folder & File Kunci

### `app/`
- **`app/Enums/AssessmentAchievement.php`**: Enum predikat capaian (Arab, Latin, rentang, deskripsi, opsi form, konversi legacy).
- **`app/Http/Middleware/RoleMiddleware.php`**: Middleware pembatasan akses berdasarkan `$request->user()->role` (mengembalikan 403 jika tidak cocok).
- **`app/Http/Controllers/`**:
  - `AuthController.php`: Login, redirect berdasarkan role, logout.
  - `ReportRecapController.php`: Menampilkan rekap rapor & preview rapor (digunakan oleh Admin dan Guru).
  - `ReportVerificationController.php`: Halaman publik verifikasi QR Code rapor (Guru, Wali Kelas, Kepala Madrasah).
  - **`Admin/`**:
    - `DashboardController.php`: Controller dashboard admin (saat ini route `/admin/dashboard` redirect ke `admin.students.index`).
    - `StudentController.php`: CRUD siswa, unduh template Excel, import Excel, export daftar akun siswa.
    - `TeacherController.php`: CRUD guru dan reset password guru.
    - `StudentPlacementController.php`: CRUD penempatan siswa ke periode akademik, kelas, dan guru pembimbing (termasuk endpoint pencarian AJAX siswa/guru/kelas).
    - `SettingController.php`: Pengaturan profil madrasah & CRUD periode akademik (`academic_periods`).
    - `ClassAssignmentController.php`: CRUD kelas dan penugasan wali kelas per periode akademik.
    - `ScoreController.php`: Input/manajemen skor legacy (juga diakses dari route guru `scores`).
  - **`Guru/`**:
    - `DashboardController.php`: Ringkasan dashboard guru.
    - `CompletionStatusController.php`: Status kelengkapan penilaian siswa yang diampu.
    - `GradeRecapController.php`: Rekap nilai siswa yang diampu.
    - `AssessmentController.php`: Navigasi pilihan materi (`tahfidz`/`tilawah`), daftar siswa per materi, dan halaman detail penilaian siswa.
    - `TahfidzProgressController.php`: CRUD catatan perkembangan harian Tahfidz.
    - `TilawahProgressController.php`: CRUD catatan perkembangan harian Tilawah.
    - `FinalAssessmentController.php`: CRUD penilaian akhir Tahfidz dan Tilawah.
  - **`Student/`**:
    - `DashboardController.php`: Dashboard siswa, daftar rapor, detail rapor, dan kompatibilitas preview rapor legacy.
    - `ReportPdfController.php`: Preview inline dan download PDF e-Raport siswa.
- **`app/Http/Requests/`**: Form Request validasi (`AdminDashboardRequest`, `TahfidzProgressRequest`, `TilawahProgressRequest`, `TahfidzFinalAssessmentRequest`, `TilawahFinalAssessmentRequest`).
- **`app/Services/`**:
  - `ReportDataService.php`: Mengumpulkan seluruh data penempatan, perkembangan, penilaian akhir, dan metadata untuk rapor.
  - `ReportPreviewDataBuilder.php`: Menyusun struktur data tabel Tahfidz & Tilawah untuk tampilan preview/rapor.
  - `ReportPdfService.php`: Merender dokumen PDF menggunakan DomPDF (`response()` & `document()`).
  - `ReportVerificationService.php`: Membuat/mengambil UUID verifikasi rapor per role penanda tangan dan menyusun data halaman verifikasi publik.
  - `StudentCredentialService.php`: Generator email login & password awal siswa berdasarkan NIS.
- **`app/Support/`**:
  - `AssessmentCompletion.php`: Helper kalkulasi status kelengkapan penilaian.
  - `PdfArabicText.php`: Helper pemrosesan teks Arab agar tampil benar di DomPDF.

### `routes/`
- `routes/web.php`: Seluruh definisi route web (publik, auth, verifikasi QR, grup `admin`, grup `guru`, grup `student`).
- `routes/console.php`: Definisi command console Artisan.

### `resources/views/`
- **`layouts/`**: `app.blade.php` (Admin), `guru.blade.php` (Guru), `student.blade.php` (Siswa).
- **`auth/`**: `login.blade.php`.
- **`admin/`**: `dashboard.blade.php`, `students/index.blade.php`, `teachers/` (`index`, `create`, `edit`, `partials/form`), `student-placements/index.blade.php`, `settings/index.blade.php`, `scores/index.blade.php`.
- **`guru/`**: `dashboard.blade.php`, `completion-status/index.blade.php`, `grade-recaps/index.blade.php`, `assessments/` (`materials`, `students`, `show`, `partials/period`, `partials/final-assessment`).
- **`student/`**: `dashboard.blade.php`, `raport-show.blade.php`.
- **`report-recaps/`**: `show.blade.php`, `preview.blade.php`, `partials/tahfidz-section.blade.php`, `partials/tilawah-section.blade.php`.
- **`reports/`**: `pdf.blade.php`, `partials/document.blade.php`, `partials/document-styles.blade.php`, `partials/letterhead.blade.php`, `partials/assessment-tables.blade.php`.
- **`report-verifications/`**: `show.blade.php`.
- **`partials/` & `components/`**: `responsive-styles.blade.php`, `responsive-drawer-script.blade.php`, `components/form/label-helper.blade.php`.

### `database/`
- `database/migrations/`: 24 file migrasi (3 bawaan Laravel + 21 migrasi domain e-Raport dari Juli–Agustus 2026).
- `database/seeders/DatabaseSeeder.php`: Seeder awal aplikasi.
- `database/factories/UserFactory.php`: Factory model User untuk testing.

---

## 4. Daftar Fitur & Alur Bisnis Saat Ini

| Area / Role | Fitur | Route Name(s) | Controller & Method | View Utama |
| :--- | :--- | :--- | :--- | :--- |
| **Publik / Auth** | Redirect Root & Login/Logout | `login`, `logout` | `AuthController@loginView`, `login`, `logout` | `auth.login` |
| **Publik** | Verifikasi QR Code Rapor (Guru, Wali Kelas, Kepala Madrasah) | `report-verifications.guru`, `.wali-kelas`, `.kepala-madrasah` | `ReportVerificationController@guru`, `homeroom`, `principal` | `report-verifications.show` |
| **Admin** | Manajemen Siswa + Template/Import Excel + Export Akun | `admin.students.*` (`index`, `store`, `update`, `destroy`, `template`, `import`, `accounts`) | `Admin\StudentController` | `admin.students.index` |
| **Admin** | Manajemen Guru + Reset Password | `admin.teachers.*` (`index`, `store`, `update`, `destroy`, `password.update`) | `Admin\TeacherController` | `admin.teachers.index` |
| **Admin** | Penempatan Siswa (Periode, Kelas, Guru Pembimbing) + Search AJAX | `admin.student-placements.*` (`index`, `store`, `update`, `destroy`, `search-students`, `search-teachers`, `classes`) | `Admin\StudentPlacementController` | `admin.student-placements.index` |
| **Admin** | Pengaturan Madrasah, Periode Akademik & Kelas/Wali Kelas | `admin.settings.*`, `admin.settings.academic-years.*`, `admin.settings.classes.*` | `Admin\SettingController`, `Admin\ClassAssignmentController` | `admin.settings.index` |
| **Admin** | Rekap & Preview Rapor Siswa | `admin.report-recaps.show`, `.preview` | `ReportRecapController@show`, `preview` | `report-recaps.show`, `report-recaps.preview` |
| **Guru** | Dashboard Guru | `guru.dashboard` | `Guru\DashboardController@index` | `guru.dashboard` |
| **Guru** | Status Kelengkapan Penilaian | `guru.completion-status.index` | `Guru\CompletionStatusController@index` | `guru.completion-status.index` |
| **Guru** | Rekap Nilai Siswa | `guru.grade-recaps.index` | `Guru\GradeRecapController@index` | `guru.grade-recaps.index` |
| **Guru** | Penilaian Tahfidz & Tilawah (Pilih Materi → Daftar Siswa → Detail) | `guru.assessments.materials`, `.students`, `.students.show` | `Guru\AssessmentController` | `guru.assessments.materials`, `.students`, `.show` |
| **Guru** | CRUD Perkembangan Tahfidz & Tilawah | `guru.assessments.tahfidz-progress.*`, `tilawah-progress.*` | `Guru\TahfidzProgressController`, `Guru\TilawahProgressController` | (diproses dari `guru.assessments.show`) |
| **Guru** | CRUD Penilaian Akhir Tahfidz & Tilawah | `guru.assessments.tahfidz-final-assessment.*`, `tilawah-final-assessment.*` | `Guru\FinalAssessmentController` | (diproses dari `guru.assessments.show`) |
| **Guru** | Rekap & Preview Rapor Siswa | `guru.report-recaps.show`, `.preview` | `ReportRecapController@show`, `preview` | `report-recaps.show`, `report-recaps.preview` |
| **Guru** | Skor Legacy | `guru.scores.index`, `.store` | `Admin\ScoreController` | `admin.scores.index` |
| **Student** | Dashboard & Daftar Rapor Siswa | `student.dashboard`, `student.reports.index` | `Student\DashboardController@index` | `student.dashboard` |
| **Student** | Lihat Rapor Online | `student.raports.show` | `Student\DashboardController@showRaport` | `student.raport-show` |
| **Student** | Preview & Unduh PDF e-Raport | `student.raports.preview`, `.download` | `Student\ReportPdfController@preview`, `download` | `reports.pdf` |

---

## 5. Skema & Relasi Database

### Tabel Inti (Aktif)

1. **`users`** (`App\Models\User`)
   - Kolom: `id`, `name`, `email` (unique), `email_verified_at`, `password`, `role` (`enum: 'admin', 'guru', 'student'`, default `'student'`), `remember_token`, `timestamps`.
   - Relasi: `hasOne(Student)`, `hasOne(Teacher)`.

2. **`students`** (`App\Models\Student`)
   - Kolom: `id`, `user_id` (FK → `users.id`, cascade delete), `nis` (unique), `personal_email` (nullable, unique), `phone_number` (varchar 16, nullable), `class`, `timestamps`.
   - Relasi: `belongsTo(User)`, `hasMany(StudentPlacement)`, `hasMany(TahfidzScore)` *(legacy)*, `hasMany(TilawahScore)` *(legacy)*.

3. **`teachers`** (`App\Models\Teacher`)
   - Kolom: `id`, `user_id` (FK → `users.id`, cascade delete), `employee_number` (nullable, unique), `position` (nullable), `timestamps`.
   - Relasi: `belongsTo(User)`, `belongsToMany(StudentPlacement, 'placement_teacher')`, `hasMany(TahfidzProgressRecord)`, `hasMany(TilawahProgressRecord)`, `hasMany(TahfidzFinalAssessment)`, `hasMany(TilawahFinalAssessment)`.

4. **`academic_periods`** (`App\Models\AcademicPeriod`)
   - Kolom: `id`, `academic_year`, `semester` (`enum: 'Ganjil', 'Genap'`), `is_active` (boolean, default `false`), `report_date` (date, nullable — tanggal resmi pengesahan rapor per periode), `timestamps`. Unique: `['academic_year', 'semester']`.
   - Relasi: `hasMany(StudentPlacement)`, `hasMany(ClassAssignment)`.

5. **`class_assignments`** (`App\Models\ClassAssignment`)
   - Kolom: `id`, `academic_period_id` (FK → `academic_periods.id`, restrict delete), `class_name`, `homeroom_teacher_id` (nullable, FK → `users.id`, restrict delete), `timestamps`. Unique: `['academic_period_id', 'class_name']`.
   - Relasi: `belongsTo(AcademicPeriod)`, `belongsTo(User, 'homeroom_teacher_id')`, `hasMany(StudentPlacement)`.

6. **`student_placements`** (`App\Models\StudentPlacement`)
   - Kolom: `id`, `student_id` (FK → `students.id`), `academic_period_id` (FK → `academic_periods.id`, restrict delete), `class_assignment_id` (FK → `class_assignments.id`), `timestamps`. Unique: `['student_id', 'academic_period_id']`.
   - Relasi: `belongsTo(Student)`, `belongsTo(AcademicPeriod)`, `belongsTo(ClassAssignment)`, `belongsToMany(Teacher, 'placement_teacher')`, `hasMany(TahfidzProgressRecord)`, `hasMany(TilawahProgressRecord)`, `hasMany(TahfidzFinalAssessment)`, `hasMany(TilawahFinalAssessment)`, `hasMany(ReportVerification)`.

7. **`placement_teacher`** *(Pivot Table)*
   - Kolom: `student_placement_id`, `teacher_id`, `timestamps`. Menghubungkan penempatan siswa dengan satu atau lebih guru pembimbing (Many-to-Many).

8. **`tahfidz_progress_records`** (`App\Models\TahfidzProgressRecord`)
   - Kolom: `id`, `student_placement_id` (FK, restrict delete), `teacher_id` (FK, restrict delete), `category` (`enum: 'perkembangan', 'penilaian_akhir'`, default `'perkembangan'`), `assessment_date` (date), `juz` (varchar 50), `surah_or_description` (text, nullable), `daily_score` (unsignedTinyInteger, nullable), `daily_achievement` (nullable), `daily_achievement_category` (varchar 30, nullable), `timestamps`.
   - Relasi: `belongsTo(StudentPlacement)`, `belongsTo(Teacher)`, `hasOne(TahfidzFinalAssessment)`.

9. **`tilawah_progress_records`** (`App\Models\TilawahProgressRecord`)
   - Kolom: `id`, `student_placement_id` (FK, restrict delete), `teacher_id` (FK, restrict delete), `category` (`enum: 'perkembangan', 'penilaian_akhir'`, default `'perkembangan'`), `assessment_date` (date), `juz` (varchar 50), `surah_or_description` (text, nullable), `fluency_score`, `fluency_achievement`, `fluency_achievement_category`, `tajwid_score`, `tajwid_achievement`, `tajwid_achievement_category`, `makhraj_score`, `makhraj_achievement`, `makhraj_achievement_category`, `timestamps`.
   - Relasi: `belongsTo(StudentPlacement)`, `belongsTo(Teacher)`, `hasOne(TilawahFinalAssessment)`.

10. **`tahfidz_final_assessments`** (`App\Models\TahfidzFinalAssessment`)
    - Kolom: `id`, `tahfidz_progress_record_id` (FK → `tahfidz_progress_records.id`, nullable/unique — *opsional untuk kompatibilitas data lama*), `student_placement_id` (FK, restrict delete), `teacher_id` (FK, restrict delete), `assessment_date` (date, nullable), `surah_name` (text, nullable), `final_score` (unsignedTinyInteger, nullable), `final_achievement` (nullable), `final_achievement_category` (varchar 30, nullable), `timestamps`.
    - Relasi: `belongsTo(StudentPlacement)`, `belongsTo(TahfidzProgressRecord, 'tahfidz_progress_record_id')`, `belongsTo(Teacher)`.

11. **`tilawah_final_assessments`** (`App\Models\TilawahFinalAssessment`)
    - Kolom: `id`, `tilawah_progress_record_id` (FK → `tilawah_progress_records.id`, nullable/unique — *opsional untuk kompatibilitas data lama*), `student_placement_id` (FK, restrict delete), `teacher_id` (FK, restrict delete), `assessment_date` (date, nullable), `surah_name` (text, nullable), `fluency_final_score` / `final_fluency_score`, `tajwid_final_score` / `final_tajwid_score`, `makhraj_final_score` / `final_makhraj_score`, `final_achievement`, `fluency_final_achievement_category`, `tajwid_final_achievement_category`, `makhraj_final_achievement_category`, `timestamps`.
    - Relasi: `belongsTo(StudentPlacement)`, `belongsTo(TilawahProgressRecord, 'tilawah_progress_record_id')`, `belongsTo(Teacher)`.

12. **`hadist_progress_records`** (`App\Models\HadistProgressRecord`)
    - Kolom: `id`, `student_placement_id` (FK, restrict delete), `teacher_id` (FK, restrict delete), `assessment_date` (date), `title` (varchar 100, nullable), `description` (text, nullable), `daily_achievement_category` (varchar 30, nullable), `timestamps`.
    - Relasi: `belongsTo(StudentPlacement)`, `belongsTo(Teacher)`.

13. **`hadist_final_assessments`** (`App\Models\HadistFinalAssessment`)
    - Kolom: `id`, `student_placement_id` (FK, restrict delete), `teacher_id` (FK, restrict delete), `assessment_date` (date, nullable), `hadist_name` (text, nullable), `final_achievement_category` (varchar 30, nullable), `timestamps`.
    - Relasi: `belongsTo(StudentPlacement)`, `belongsTo(Teacher)`.

14. **`report_verifications`** (`App\Models\ReportVerification`)
    - Kolom: `id`, `student_placement_id` (FK, cascade delete), `role` (varchar 32: `guru`, `wali_kelas`, `kepala_madrasah`), `uuid` (uuid, unique), `timestamps`. Unique: `['student_placement_id', 'role']`.
    - Relasi: `belongsTo(StudentPlacement)`.

13. **`settings`** (`App\Models\Setting`)
    - Kolom: `id`, `key` (unique), `value` (text, nullable), `timestamps`. Menyimpan konfigurasi madrasah (nama kepala madrasah, tahun ajaran aktif, kop surat, dll.).

### Tabel Legacy (Tetap Dipertahankan untuk Kompatibilitas Data Lama)
- **`tahfidz_scores`** (`App\Models\TahfidzScore`), **`tilawah_scores`** (`App\Models\TilawahScore`), **`tajwid_scores`** (`App\Models\TajwidScore`): Struktur penilaian versi awal yang masih terhubung ke `students.id`. **Jangan dihapus** demi keamanan data historis produksi.
- **Tabel Sistem Laravel:** `sessions`, `password_reset_tokens`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`.

---

## 6. Aturan Wajib Revisi Sistem

Seluruh proses revisi dan pengembangan fitur ke depan **WAJIB** mematuhi aturan berikut tanpa pengecualian:

1. **Proteksi Data Produksi:**
   - **DILARANG KERAS** menjalankan atau menyarankan perintah destruktif seperti `php artisan migrate:fresh`, `php artisan migrate:refresh`, `php artisan db:wipe`, atau menghapus kolom/tabel lama karena aplikasi ini sudah memiliki data aktif di server produksi.
2. **Migrasi Non-Destruktif:**
   - Jika revisi fitur membutuhkan penyesuaian database, **WAJIB** membuat file migrasi baru yang bersifat non-destruktif: hanya menambah tabel baru atau menambah kolom baru yang bersifat `nullable()` atau memiliki nilai `default()`.
3. **Konsistensi Konteks:**
   - Selalu baca `PROJECT_CONTEXT.md` sebelum merencanakan perubahan kode.
   - Jelaskan daftar file yang akan disentuh sebelum mulai mengedit.
   - Perbarui `PROJECT_CONTEXT.md` setiap kali revisi selesai dilakukan agar dokumentasi selalu sinkron dengan kondisi kode terbaru.
