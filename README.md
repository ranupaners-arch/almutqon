# Al-Mutqon

Platform web untuk lembaga kursus bahasa Arab Al-Mutqon: profil program, pendaftaran, pembayaran, serta portal khusus peserta, pengajar, dan admin.

## Fitur utama

- Profil lembaga & informasi program kursus (offline, online, dauroh)
- Pendaftaran peserta dengan akun (registrasi/login email, login dengan Google OAuth, reset password)
- Portal peserta: status pendaftaran, riwayat pembayaran, unggah/unduh tugas, jurnal & materi, kalender, profil
- Pembayaran kursus dengan struk/kwitansi PDF (generator PDF & QR code native PHP, tanpa library pihak ketiga)
- Donasi manual (transfer bank, e-wallet, QRIS) dengan kode unik per transaksi
- Portal pengajar: absensi, agenda, RPP, tugas, rekap, data SDM & wali santri
- Panel admin: kelola pendaftar, pembayaran, donasi, jurnal, agenda, pengajar, dan artikel
- Artikel/blog informasi lembaga
- Notifikasi WhatsApp (pendaftaran, status lunas, reminder via cron) dan email (SMTP)
- Integrasi verifikasi dokumen via API internal verif.almutqon

## Tech stack

- PHP 8.1+ (native, tanpa framework)
- PostgreSQL 16, via PDO (`pdo_pgsql`)
- HTML, CSS, JavaScript vanilla
- Apache dengan `.htaccess` (atau aturan Nginx yang setara)
- Tanpa dependency Composer/npm — PDF, QR code, dan klien SMTP ditulis sendiri

## Menjalankan secara lokal

Kebutuhan sistem: PHP 8.1+ (extension `curl`, `fileinfo`, `json`, `mbstring`, `openssl`, `pdo`, `pdo_pgsql`) dan Docker untuk database lokal.

1. Salin `.env.example` menjadi `.env`, lalu ganti `DB_PASS` dengan password lokal Anda.
2. Nyalakan database: `docker compose up -d` (PostgreSQL di `127.0.0.1:5432`, Adminer di <http://127.0.0.1:8081/?pgsql=db>).
3. Jalankan migrasi: `php database/migrate.php`.
4. Jalankan aplikasi: `php -S 127.0.0.1:8000 router.php`.
5. Buka <http://localhost:8000>. Pastikan `APP_URL` di `.env` sama dengan alamat ini.

Data database lokal disimpan di volume Docker `almutqon_pgdata`. `docker compose down -v` menghapusnya.

Periksa kebutuhan runtime dengan:

```bash
php tools/preflight.php --database
```

## Struktur folder

- `admin/`, `auth/`, `api/`, `pages/`, `pengajar/`: entry point aplikasi (panel admin, autentikasi, endpoint API, halaman publik/peserta, portal pengajar)
- `components/`, `layouts/`: komponen dan layout tampilan yang dipakai bersama
- `config/`: konfigurasi dan helper runtime (database, mail, WhatsApp, Google OAuth, pembayaran, donasi, PDF, QR code, dll.)
- `database/`: migrasi skema PostgreSQL (`migrations/*.sql`) dan runner `migrate.php`
- `css/`, `js/`, `assets/`: aset front-end dan upload gambar publik
- `storage/`: jurnal, materi, dan backup yang tidak boleh diakses melalui HTTP
- `tests/`: pengujian CLI
- `tools/`: utilitas operator CLI (preflight, backup, build release, sinkronisasi data)

## Deploy/rilis

Tidak ada pipeline CI/CD otomatis. Paket rilis dibuat manual dengan:

```bash
php tools/build-release.php
```

Perintah ini menghasilkan direktori timestamp di `release/` (tanpa `.env`, tes, dokumentasi internal, tool operator, dan file upload lokal), yang kemudian diunggah manual ke document root server. Panduan lengkap production tersedia di [DEPLOYMENT.md](DEPLOYMENT.md).

## Kredit

Dibuat oleh **Ranupane Rimba Argana**, founder [Kukerjain](https://kukerjain.dev) — lihat profil di [ranupane.kukerjain.dev](https://ranupane.kukerjain.dev).
