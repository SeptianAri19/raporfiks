# Deployment Production

## Topologi yang Disarankan

- Linux, Nginx/Apache, PHP-FPM 8.3+, MySQL/MariaDB, dan HTTPS.
- Document root: `/var/www/e-raport/public`.
- User PHP-FPM/web server hanya membutuhkan hak tulis pada `storage` dan `bootstrap/cache`.
- Backup terverifikasi sebelum setiap update.

## Instalasi Pertama

```bash
git clone <url-repository> /var/www/e-raport
cd /var/www/e-raport
composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction
cp .env.example .env
php artisan key:generate
```

Isi `.env` dengan database production, domain HTTPS, dan pengaturan berikut:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://eraport.example.sch.id
LOG_LEVEL=warning
SESSION_ENCRYPT=true
SESSION_SECURE_COOKIE=true
```

Jangan jalankan `key:generate` lagi setelah aplikasi menyimpan data terenkripsi atau session aktif.

## Build dan Aktivasi

```bash
npm ci
npm run build
php artisan migrate --force
php artisan storage:link
php artisan optimize
```

Build aset dapat dilakukan di CI dan artefak `public/build` dikirim ke server. Jika build dilakukan di server, Node/npm hanya diperlukan saat deployment.

Atur permission, contoh untuk Debian/Ubuntu:

```bash
sudo chown -R deploy:www-data /var/www/e-raport
sudo find /var/www/e-raport -type f -exec chmod 0644 {} \;
sudo find /var/www/e-raport -type d -exec chmod 0755 {} \;
sudo chmod -R ug+rwx /var/www/e-raport/storage /var/www/e-raport/bootstrap/cache
```

Jangan memberi permission `777`. Pastikan `.env` tidak dapat dilayani web server.

## Update dengan Maintenance Mode

```bash
cd /var/www/e-raport
php artisan down --retry=60
git pull --ff-only
composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction
npm ci
npm run build
php artisan migrate --force
php artisan optimize
php artisan up
```

Jika memakai queue worker, restart setelah deploy:

```bash
php artisan queue:restart
```

## Checklist Setelah Deploy

- `php artisan about --only=environment` menunjukkan production dan debug OFF.
- `php artisan migrate:status` menunjukkan seluruh migration `Ran`.
- `php artisan route:cache`, `config:cache`, dan `view:cache` berhasil (tercakup oleh `optimize`).
- `public/storage` adalah symlink yang benar dan `public/build/manifest.json` tersedia.
- Login admin/guru/siswa, upload logo, impor Excel, preview PDF, download PDF, dan QR diuji melalui HTTPS.
- Scheduler dipasang bila command terjadwal ditambahkan: `* * * * * cd /var/www/e-raport && php artisan schedule:run >/dev/null 2>&1`.
- Monitoring disk, error log, database, dan backup aktif.

## Rollback Deployment

Kode dapat dikembalikan ke release sebelumnya, tetapi migration hanya boleh di-rollback setelah dampaknya diperiksa. Utamakan restore database dari backup konsisten. Jangan memakai `migrate:fresh` pada server berisi data.
