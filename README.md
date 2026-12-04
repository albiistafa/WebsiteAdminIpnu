# Sistem Administrasi PC IPNU IPPNU Kota Malang

Aplikasi internal Laravel 13 untuk kelembagaan, periode dan pengurus, anggota, kaderisasi, persuratan, dokumen privat, persetujuan akun, audit, dan kejadian keamanan.

## Menjalankan secara lokal

Prasyarat langsung: PHP 8.4+, Composer, Node.js 24+, dan SQLite. Salin `.env.example` menjadi `.env`, sesuaikan koneksi, lalu:

```bash
composer install
npm ci
php artisan key:generate
php artisan migrate --seed
npm run build
php artisan serve
```

Buat akun awal dengan `php artisan app:create-superadmin email@domain`. Superadmin dan BPH wajib mengaktifkan TOTP sebelum membuka fitur istimewa.

Untuk stack PostgreSQL 18, Nginx, queue, dan ClamAV, isi variabel database di `.env`, lalu jalankan `docker compose up --build`. PostgreSQL tidak dipublikasikan ke host. File tetap berada di karantina jika ClamAV gagal.

## Pemeriksaan sebelum rilis

```bash
vendor/bin/pint --test
php artisan test
composer audit
npm audit --audit-level=high
npm run build
```

Jalankan OWASP ZAP baseline dan uji EICAR hanya pada lingkungan staging. Target teknis adalah OWASP ASVS 5.0.0 Level 2; lihat `docs/asvs-l2-checklist.md`. Target bukan klaim sertifikasi formal.

Dokumentasi utama: `DESIGN.md`, `SECURITY.md`, `docs/erd.md`, `docs/threat-model.md`, dan `docs/asvs-l2-checklist.md`.
