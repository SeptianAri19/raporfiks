# E-Raport Tahfidz dan Tilawah MIM Al-Akbar Pandeyan

Aplikasi web untuk mengelola data akademik, penempatan siswa, penilaian Tahfidz dan Tilawah, rekap rapor, PDF, serta verifikasi tanda tangan melalui QR. Antarmuka dan dokumentasi ditujukan untuk operasional madrasah.

## Teknologi

- Laravel 13 dan PHP 8.3.
- MySQL/MariaDB untuk production; SQLite dapat dipakai saat pengembangan dan test.
- Blade, Vite 8, dan Tailwind CSS 4.
- Dompdf untuk PDF, Simple QrCode untuk QR, dan PhpSpreadsheet untuk impor/ekspor Excel.
- PHPUnit 12 untuk test otomatis.

## Fitur

### Role Admin

- Mengelola guru, siswa, kredensial awal siswa, tahun ajaran, semester aktif, kelas, dan wali kelas.
- Menempatkan siswa dan guru pengampu ke kelas/periode.
- Mengimpor siswa dan mengekspor akun melalui Excel.
- Mengatur identitas madrasah, logo, serta kepala madrasah.
- Melihat rekap dan pratinjau rapor.

### Role Guru

- Melihat siswa sesuai penugasan.
- Menginput, memperbarui, dan menghapus perkembangan serta penilaian akhir Tahfidz/Tilawah.
- Memantau kelengkapan penilaian dan rekap nilai.
- Melihat pratinjau rapor siswa yang menjadi tanggung jawabnya.

### Role Siswa

- Melihat riwayat rapor per kelas dan periode.
- Membuka pratinjau serta mengunduh rapor PDF miliknya sendiri.

## Persyaratan Server

- Linux 64-bit, Nginx atau Apache, HTTPS, dan akses cron.
- PHP `^8.3`, Composer 2, serta Node.js versi LTS dengan npm untuk membangun aset.
- MySQL 8+/MariaDB 10.6+ yang memakai `utf8mb4`.
- Extension PHP: `ctype`, `dom`, `fileinfo`, `filter`, `gd`, `hash`, `iconv`, `json`, `libxml`, `mbstring`, `openssl`, `pdo_mysql`, `session`, `simplexml`, `tokenizer`, `xml`, `xmlreader`, `xmlwriter`, `zip`, dan `zlib`.
- Folder `storage` dan `bootstrap/cache` harus dapat ditulis oleh user web server.

## Instalasi

```bash
git clone <url-repository> e-raport
cd e-raport
composer install
cp .env.example .env
php artisan key:generate
```

Atur koneksi database dan `APP_URL` pada `.env`, lalu jalankan:

```bash
php artisan migrate
php artisan storage:link
npm ci
npm run build
php artisan optimize
```

Panduan lebih lengkap tersedia di [docs/INSTALLATION.md](docs/INSTALLATION.md).

## Akun Awal

Seeder hanya mengisi identitas awal madrasah dan tidak membuat akun berpassword publik. Buat admin pertama melalui Tinker:

```bash
php artisan tinker
```

```php
App\Models\User::create([
    'name' => 'Administrator',
    'email' => 'admin@example.sch.id',
    'password' => 'ganti-dengan-password-kuat',
    'role' => 'admin',
]);
```

Model akan melakukan hashing password otomatis. Gunakan password unik minimal 12 karakter dan jangan menaruhnya di repository. Setelah admin tersedia, guru dan siswa dibuat dari antarmuka admin.

Password awal siswa dibuat dari `APP_KEY` dan NIS menggunakan HMAC, sehingga tidak sama dengan NIS dan tidak disimpan plaintext. Admin mengunduhnya melalui **Data Siswa → Data Akun**. Jangan mengganti `APP_KEY` setelah akun siswa dibuat karena hasil kredensial awal yang diekspor akan berubah.

## Struktur Folder

- `app/Http/Controllers`: alur request per role.
- `app/Http/Requests`: validasi dan otorisasi form penilaian.
- `app/Models`: model dan relasi data.
- `app/Services`: penyusunan data rapor, PDF, dan verifikasi QR.
- `database/migrations`: versi skema database; `database/seeders` berisi data awal non-rahasia.
- `resources/views`: Blade untuk admin, guru, siswa, dan PDF.
- `resources/css` dan `resources/js`: entry point aset Vite.
- `routes/web.php`: route web beserta perlindungan role.
- `tests`: test unit dan feature.
- `docs`: panduan instalasi, deployment, backup, dan maintenance.

## Deployment

Ringkasan deployment Linux:

```bash
git clone <url-repository> /var/www/e-raport
cd /var/www/e-raport
composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction
cp .env.example .env
# isi .env production dan jalankan php artisan key:generate hanya pada instalasi baru
npm ci && npm run build
php artisan migrate --force
php artisan storage:link
php artisan optimize
```

Arahkan document root web server ke `public/`, aktifkan HTTPS, dan beri hak tulis hanya pada `storage` serta `bootstrap/cache`. Ikuti checklist di [docs/DEPLOYMENT.md](docs/DEPLOYMENT.md).

## Backup

Backup harus mencakup database dan `storage/app/public`. Contoh MySQL:

```bash
mysqldump --single-transaction --routines --triggers -u eraport -p eraport | gzip > eraport-$(date +%F-%H%M).sql.gz
tar -czf eraport-storage-$(date +%F-%H%M).tar.gz storage/app/public
```

Simpan hasil di lokasi terenkripsi di luar server. Detail restore ada di [docs/BACKUP.md](docs/BACKUP.md).

## Restore

Aktifkan maintenance mode, pulihkan database dan storage, lalu bersihkan cache:

```bash
php artisan down
gunzip -c backup.sql.gz | mysql -u eraport -p eraport
tar -xzf backup-storage.tar.gz
php artisan optimize:clear
php artisan optimize
php artisan up
```

## Maintenance

- Clear cache: `php artisan optimize:clear`.
- Bangun cache production: `php artisan optimize`.
- Migrasi: `php artisan migrate --force`.
- Update aplikasi: backup, `git pull --ff-only`, install dependency, build aset, migrasi, lalu optimize.
- Logo, identitas sekolah, dan kepala madrasah: menu **Admin → Pengaturan**.
- Tahun ajaran dan kelas: menu **Admin → Pengaturan**.
- Guru: menu **Admin → Data Guru**.
- Siswa: menu **Admin → Data Siswa**, lalu tempatkan melalui **Penempatan Siswa**.

Lihat [docs/MAINTENANCE.md](docs/MAINTENANCE.md) untuk prosedur operasional dan reset password admin.

## Troubleshooting

- **Logo tidak muncul:** pastikan upload berhasil, `php artisan storage:link` sudah dijalankan, dan `storage/app/public` dapat dibaca.
- **PDF gagal:** pastikan extension `dom`, `gd`, `mbstring`, dan font server tersedia; periksa `storage/logs/laravel.log`.
- **QR tidak tampil:** pastikan `APP_URL` benar, HTTPS aktif, dan extension `gd` tersedia.
- **Permission storage:** set owner ke user web server dan beri hak tulis pada `storage` serta `bootstrap/cache`.
- **Tampilan tanpa CSS:** jalankan `npm ci && npm run build` dan pastikan `public/build/manifest.json` tersedia.
- **Cache lama:** jalankan `php artisan optimize:clear && php artisan optimize`.
- **Migrasi gagal:** hentikan deployment, baca log, periksa koneksi/privilege database, dan pulihkan backup bila diperlukan.

## Lisensi

Kode aplikasi menggunakan lisensi MIT sebagaimana dinyatakan pada `composer.json`. Dependency pihak ketiga mengikuti lisensinya masing-masing. Identitas, logo, dan data madrasah bukan bagian dari lisensi kode.
