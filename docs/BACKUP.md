# Backup dan Restore

## Kebijakan Minimum

- Backup database harian dan `storage/app/public` setiap ada perubahan upload.
- Enkripsi backup dan simpan minimal satu salinan di luar server.
- Terapkan retensi, misalnya 7 harian, 4 mingguan, dan 12 bulanan.
- Uji restore secara berkala pada server terpisah.

## Backup MySQL/MariaDB

```bash
mkdir -p /srv/backup/e-raport
mysqldump --single-transaction --routines --triggers -u eraport -p eraport \
  | gzip > /srv/backup/e-raport/db-$(date +%F-%H%M).sql.gz
```

Opsi `-p` meminta password secara interaktif sehingga password tidak muncul pada history shell. Untuk otomasi, gunakan credential file dengan permission ketat atau secret manager.

## Backup Storage dan Environment

```bash
cd /var/www/e-raport
tar -czf /srv/backup/e-raport/storage-$(date +%F-%H%M).tar.gz storage/app/public
cp .env /srv/backup/e-raport/env-$(date +%F-%H%M)
chmod 0600 /srv/backup/e-raport/env-*
```

File `.env` mengandung rahasia; enkripsi sebelum dipindahkan dari server. `vendor`, `node_modules`, cache, log, dan `public/build` tidak perlu dibackup karena dapat dibuat ulang.

## Restore

1. Pastikan versi kode sesuai dengan migration pada backup.
2. Aktifkan maintenance mode dan buat backup kondisi saat ini.
3. Pulihkan database serta storage.
4. Jalankan migrasi yang memang lebih baru dan bangun ulang cache.

```bash
cd /var/www/e-raport
php artisan down
gunzip -c /srv/backup/e-raport/db-YYYY-MM-DD-HHMM.sql.gz | mysql -u eraport -p eraport
tar -xzf /srv/backup/e-raport/storage-YYYY-MM-DD-HHMM.tar.gz
php artisan migrate --force
php artisan storage:link
php artisan optimize:clear
php artisan optimize
php artisan up
```

Sesudah restore, cek jumlah user/penempatan, login, logo, preview PDF, download PDF, dan QR. Jangan menimpa `APP_KEY` dengan key baru; data terenkripsi lama bergantung pada key dari backup.

## SQLite Pengembangan

Jika memakai SQLite lokal, hentikan proses yang menulis database lalu salin `database/database.sqlite`. File ini bukan pola deployment production dan diabaikan Git.
