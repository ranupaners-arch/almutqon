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

Kebutuhan: PHP 8.1+ (extension `curl`, `fileinfo`, `json`, `mbstring`, `openssl`, `pdo`, `pdo_pgsql`), Docker dengan Docker Compose, dan `openssl`. Semua perintah dijalankan dari folder repo.

### Setup pertama kali

1. Ambil versi terbaru:

   ```bash
   git switch main
   git pull
   ```

2. Buat `.env` dan isi password database acak:

   ```bash
   cp .env.example .env
   sed -i "s/^DB_PASS=.*/DB_PASS=$(openssl rand -hex 16)/" .env
   ```

   Isian lain (SMTP, Google OAuth, WhatsApp, verifikasi) boleh kosong; fitur yang kosong dilewati tanpa error.

3. Nyalakan PostgreSQL dan Adminer. Pertama kali, Docker mengunduh image dulu (beberapa menit):

   ```bash
   docker compose up -d
   docker compose ps          # tunggu sampai db berstatus healthy
   ```

4. Buat tabel, lalu periksa:

   ```bash
   php database/migrate.php
   php tools/preflight.php --database
   ```

   Semua baris preflight harus `PASS`.

5. Jalankan aplikasi dan biarkan terminal ini terbuka (berhenti dengan Ctrl+C):

   ```bash
   php -S 127.0.0.1:8000 router.php
   ```

   Buka <http://localhost:8000>. `APP_URL` di `.env` harus sama dengan alamat ini.

6. Buat akun admin. Database baru masih kosong, jadi daftarkan akun biasa lewat tombol daftar di situs, lalu jadikan admin dari terminal lain (ganti emailnya):

   ```bash
   docker compose exec db psql -U almutqon -d almutqon \
     -c "UPDATE users SET peran = 'admin' WHERE email = 'email-anda@contoh.com';"
   ```

   Masuk lewat <http://localhost:8000/admin/login.php>.

### Pemakaian sehari-hari

```bash
docker compose up -d                  # nyalakan database
php database/migrate.php              # jalankan bila ada file baru di database/migrations/
php -S 127.0.0.1:8000 router.php      # jalankan aplikasi
```

Matikan dengan Ctrl+C lalu `docker compose down`. Data tetap tersimpan di volume Docker `almutqon_pgdata`. `docker compose down -v` **menghapus seluruh data database lokal**.

### Melihat isi database

Buka Adminer di <http://127.0.0.1:8081/?pgsql=db>: sistem PostgreSQL, server `db`, pengguna/kata sandi/basis data sesuai `DB_USER`, `DB_PASS`, dan `DB_NAME` di `.env`. Dari terminal: `docker compose exec db psql -U almutqon -d almutqon`.

### Tes

```bash
php tests/identitas.php
php tests/identitas-concurrency.php
AMQ_ADMIN_EMAIL=email-anda@contoh.com AMQ_ADMIN_PASS='password-anda' \
  php tests/perbaikan.php http://localhost:8000
```

Untuk memeriksa bahwa tidak ada halaman yang error, jalankan crawler. Skrip ini menyalakan PostgreSQL sementara di Docker, mengisi semua tabel dengan data uji, lalu membuka setiap halaman sebagai tamu, peserta, pengajar, direktur, dan admin. `.env` dan database lokal tidak disentuh:

```bash
tests/crawl-halaman.sh
```

Hasil akhirnya harus `0 bermasalah`. Port bisa diatur lewat `CRAWL_APP_PORT` dan `CRAWL_DB_PORT`.

`tests/perbaikan.php` butuh server dari langkah 5 menyala. Tanpa layanan verifikasi yang berjalan, tiga tes integrasi verifikasi gagal dan bagian e2e verifikasi dilewati; itu wajar.

### Masalah umum

- **Port 5432 sudah dipakai** (PostgreSQL lain di mesin ini): ubah `DB_PORT` di `.env`, misalnya `5434`, lalu `docker compose up -d` lagi.
- **`Terjadi gangguan koneksi database`**: database belum menyala atau `DB_*` di `.env` tidak cocok. Cek `docker compose ps`.
- **Password database diganti setelah volume dibuat**: PostgreSQL tetap memakai password lama. Kembalikan nilai lama di `.env`, atau hapus data dengan `docker compose down -v` lalu ulangi dari langkah 3.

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
