# Changelog

Semua perubahan penting pada aplikasi dicatat dalam berkas ini.

## [Unreleased]

### Keamanan dan Kesiapan Production

- Memperketat session login, rate limit, validasi, otorisasi input nilai legacy, dan rendering data dinamis.
- Menghilangkan akun default berpassword publik dari seeder.
- Mengganti password siswa berbasis NIS dengan kredensial awal kuat berbasis HMAC `APP_KEY`.
- Memperbarui dependency Guzzle untuk menutup advisory keamanan.
- Mengganti Tailwind Play CDN dengan aset production yang dibangun melalui Vite.
- Menambahkan dokumentasi instalasi, deployment, backup/restore, dan maintenance.

### Fitur Utama Selesai

- Manajemen admin untuk guru, siswa, periode akademik, kelas, wali kelas, dan penempatan.
- Alur penilaian perkembangan serta penilaian akhir Tahfidz dan Tilawah oleh guru.
- Dashboard, status kelengkapan, rekap nilai, dan rekap rapor.
- Portal siswa untuk preview dan download PDF rapor.
- Verifikasi penandatangan rapor melalui QR dan UUID.
- Pengaturan identitas madrasah, logo, dan kepala madrasah.
