# Maintenance Teknis

## Update Project

```bash
cd /var/www/e-raport
php artisan down --retry=60
git pull --ff-only
composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction
npm ci
npm run build
php artisan migrate --force
php artisan optimize
php artisan queue:restart
php artisan up
```

Selalu backup database dan storage sebelum update. Baca `CHANGELOG.md` dan periksa migration baru sebelum eksekusi.

## Cache dan Optimasi

```bash
php artisan optimize:clear
php artisan optimize
```

Gunakan `optimize:clear` saat konfigurasi/view terasa lama. Jalankan `optimize` kembali di production setelah `.env` atau kode berubah.

## Migration

Status dan eksekusi:

```bash
php artisan migrate:status
php artisan migrate --force
```

Rollback batch terakhir hanya setelah backup dan pemeriksaan migration:

```bash
php artisan migrate:rollback --step=1 --force
```

Jangan gunakan `migrate:fresh`, `db:wipe`, atau `migrate:reset` pada database berisi data.

## Reset Password Admin melalui Tinker

```bash
php artisan tinker
```

```php
$admin = App\Models\User::where('role', 'admin')
    ->where('email', 'admin@example.sch.id')
    ->firstOrFail();
$admin->update(['password' => 'password-baru-yang-kuat']);
```

Password di-hash otomatis oleh model. Jangan mencatat password di log, tiket publik, atau repository.

## Update Composer

Untuk server production, gunakan lockfile:

```bash
composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction
composer audit --locked
```

Pembaruan versi dependency dilakukan dan diuji di lingkungan development:

```bash
composer update
composer audit --locked
php artisan test
```

Commit `composer.json` dan `composer.lock` bersama-sama.

## Operasional Admin

- Logo dan identitas madrasah: **Admin → Pengaturan → Identitas Madrasah**.
- Kepala madrasah/NIP: **Admin → Pengaturan**.
- Tahun ajaran, semester aktif, kelas, dan wali kelas: **Admin → Pengaturan**.
- Guru: **Admin → Data Guru**; password dapat direset dari aksi pada baris guru.
- Siswa: **Admin → Data Siswa**; impor Excel tersedia dari halaman yang sama.
- Penugasan siswa/guru: **Admin → Penempatan Siswa**.

Sesudah mengganti identitas atau logo, buka preview PDF. Jika hasil lama masih muncul, jalankan `php artisan optimize:clear` lalu `php artisan optimize`.

## Pemeriksaan Berkala

- Tinjau `storage/logs/laravel.log` tanpa membagikan data sensitif.
- Pantau kapasitas database, disk, dan folder backup.
- Jalankan `composer audit --locked`, `npm audit`, dan test sebelum release.
- Uji restore backup, PDF, QR, dan hak akses setiap role.
