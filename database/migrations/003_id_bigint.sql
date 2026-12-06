-- Semua kolom id dan kolom rujukan id menjadi BIGINT.
--
-- Kode memakai (int) $_GET/$_POST lalu WHERE id = ?. Integer PHP 64-bit, tetapi
-- INTEGER PostgreSQL hanya sampai 2.147.483.647, sehingga angka besar (mis. Enrollment
-- ID 10 digit yang dicoba sebagai id di find_*_by_reference(), atau ?id= yang diketik
-- manual) memicu "value out of range" dan HTTP 500. Di MySQL kolomnya INT UNSIGNED
-- dan perbandingan semacam itu hanya tidak menemukan baris.
-- Dengan BIGINT, rentangnya sama dengan integer PHP. Sequence identity ikut berubah tipe.

ALTER TABLE users             ALTER COLUMN id TYPE BIGINT;
ALTER TABLE password_resets   ALTER COLUMN id TYPE BIGINT;
ALTER TABLE articles          ALTER COLUMN id TYPE BIGINT;
ALTER TABLE agenda            ALTER COLUMN id TYPE BIGINT;
ALTER TABLE program_prices    ALTER COLUMN id TYPE BIGINT;
ALTER TABLE program_discounts ALTER COLUMN id TYPE BIGINT;
ALTER TABLE donasi            ALTER COLUMN id TYPE BIGINT;
ALTER TABLE materi_kursus     ALTER COLUMN id TYPE BIGINT;

ALTER TABLE pendaftar
    ALTER COLUMN id TYPE BIGINT,
    ALTER COLUMN user_id TYPE BIGINT,
    ALTER COLUMN diskon_id TYPE BIGINT;

ALTER TABLE jurnal_peserta
    ALTER COLUMN id TYPE BIGINT,
    ALTER COLUMN pendaftar_id TYPE BIGINT,
    ALTER COLUMN pengajar_id TYPE BIGINT;

ALTER TABLE absensi
    ALTER COLUMN id TYPE BIGINT,
    ALTER COLUMN pendaftar_id TYPE BIGINT;

ALTER TABLE perwalian
    ALTER COLUMN id TYPE BIGINT,
    ALTER COLUMN pengajar_id TYPE BIGINT,
    ALTER COLUMN pendaftar_id TYPE BIGINT;

ALTER TABLE jadwal_sepakatan
    ALTER COLUMN id TYPE BIGINT,
    ALTER COLUMN pendaftar_id TYPE BIGINT;

ALTER TABLE rpp
    ALTER COLUMN id TYPE BIGINT,
    ALTER COLUMN pengajar_id TYPE BIGINT,
    ALTER COLUMN materi_id TYPE BIGINT;
