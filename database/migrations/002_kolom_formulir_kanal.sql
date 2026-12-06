-- Kolom yang dipakai kode tetapi tidak pernah ada di file migrasi (dulu
-- ditambahkan manual di DB live; lihat docs/internal/CATATAN.md 17 Sep).
--  * pendaftar.nama_panggilan, jenis_kelamin, usia: field formulir pendaftaran
--  * pendaftar.kanal_pembayaran dan donasi.kanal_pembayaran: bank/e-wallet tujuan
-- Nullable seperti definisi aslinya.

ALTER TABLE pendaftar
    ADD COLUMN nama_panggilan VARCHAR(100),
    ADD COLUMN jenis_kelamin VARCHAR(20),
    ADD COLUMN usia SMALLINT CHECK (usia BETWEEN 0 AND 255),
    ADD COLUMN kanal_pembayaran VARCHAR(30);

ALTER TABLE donasi
    ADD COLUMN kanal_pembayaran VARCHAR(30);
