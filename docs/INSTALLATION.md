# Instalasi E-Raport

## 1. Persiapan

Siapkan PHP 8.3+, Composer 2, MySQL/MariaDB, Node.js LTS, npm, dan extension PHP yang tercantum pada `README.md`. Document root web server wajib mengarah ke folder `public`, bukan root repository.

Verifikasi lingkungan:

```bash
php -v
composer --version
node --version
npm --version
```

## 2. Ambil Source Code

```bash
git clone <url-repository> e-raport
cd e-raport
composer install
cp .env.example .env
php artisan key:generate
```

Jangan menyalin `.env` dari komputer lain. `APP_KEY` harus unik per instalasi dan tidak boleh masuk Git.

## 3. Konfigurasi Environment

Minimal sesuaikan nilai berikut:

```dotenv
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=eraport
DB_USERNAME=eraport
DB_PASSWORD=password-lokal

SESSION_SECURE_COOKIE=false
```

Nilai di atas hanya untuk pengembangan. Gunakan konfigurasi aman pada `.env.example` untuk production.

## 4. Database dan Storage

Database harus kosong pada instalasi baru. Jalankan:

```bash
php artisan migrate
php artisan storage:link
```

Seeder hanya berisi identitas awal dan tidak membuat akun default:

```bash
php artisan db:seed
```

Buat admin pertama melalui prosedur Tinker pada `README.md`.

## 5. Aset Frontend

```bash
npm ci
npm run build
```

Build berhasil bila `public/build/manifest.json` tersedia. Untuk pengembangan interaktif gunakan `npm run dev` pada terminal terpisah.

## 6. Verifikasi

```bash
composer validate --strict
composer check-platform-reqs
php artisan test
php artisan route:list --except-vendor
```

Setelah login sebagai admin, isi tahun ajaran, kelas, guru, penempatan, identitas sekolah, dan kepala madrasah sebelum guru mulai menilai.
