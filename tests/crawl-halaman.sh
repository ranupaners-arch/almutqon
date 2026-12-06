#!/usr/bin/env bash
# tests/crawl-halaman.sh — buka setiap halaman PHP sebagai tamu, peserta, pengajar,
# direktur, dan admin pada database berisi data, lalu laporkan halaman yang error.
#
# Memakai PostgreSQL sementara di Docker (data di tmpfs, hanya 127.0.0.1) dan `php -S`.
# Kredensial dibuat acak per proses; .env dan database lokal tidak disentuh.
# Semua resource dibersihkan saat selesai.
#
# Pakai:  tests/crawl-halaman.sh
# Opsi lewat env: CRAWL_APP_PORT (8765), CRAWL_DB_PORT (55432), CRAWL_DB_IMAGE (postgres:16)
# Keluar 0 bila tidak ada masalah, 1 bila ada halaman bermasalah, 2 bila persiapan gagal.
#
# Yang dianggap masalah: HTTP 500, atau isi halaman / log server memuat Fatal error,
# Uncaught, Warning, Notice, Deprecated, SQLSTATE, atau pesan gagal koneksi database.
# Hanya permintaan GET; aksi POST diuji oleh tests/perbaikan.php.
set -uo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
APP_PORT="${CRAWL_APP_PORT:-8765}"
DB_PORT="${CRAWL_DB_PORT:-55432}"
DB_IMAGE="${CRAWL_DB_IMAGE:-postgres:16}"
DB_CONTAINER="almutqon-crawl-db"

command -v docker >/dev/null || { echo "docker tidak ditemukan." >&2; exit 2; }
command -v php >/dev/null || { echo "php tidak ditemukan." >&2; exit 2; }
for p in "$APP_PORT" "$DB_PORT"; do
    if ss -ltn 2>/dev/null | grep -q ":$p "; then
        echo "Port $p sudah dipakai. Atur CRAWL_APP_PORT / CRAWL_DB_PORT." >&2
        exit 2
    fi
done

rand() { openssl rand -hex 16; }
DB_PASSWORD="$(rand)"
USER_PASSWORD="Uji$(openssl rand -hex 6)9"
OUT="$(mktemp -d)"

kill_port() {
    for pid in $(ss -ltnp "sport = :$1" 2>/dev/null | grep -o 'pid=[0-9]*' | cut -d= -f2); do
        kill "$pid" 2>/dev/null || true
    done
}
cleanup() {
    kill_port "$APP_PORT"
    docker rm -f "$DB_CONTAINER" >/dev/null 2>&1 || true
    rm -rf "$OUT"
}
trap cleanup EXIT

docker rm -f "$DB_CONTAINER" >/dev/null 2>&1 || true
docker run -d --rm --name "$DB_CONTAINER" \
    -e POSTGRES_USER=almutqon -e POSTGRES_PASSWORD="$DB_PASSWORD" -e POSTGRES_DB=almutqon \
    --tmpfs /var/lib/postgresql \
    -p "127.0.0.1:${DB_PORT}:5432" \
    "$DB_IMAGE" >/dev/null || { echo "Database uji gagal dijalankan." >&2; exit 2; }

echo "Menunggu database siap..."
for _ in $(seq 1 60); do
    docker exec "$DB_CONTAINER" pg_isready -U almutqon -d almutqon >/dev/null 2>&1 && break
    sleep 1
done
sleep 2

export DB_HOST=127.0.0.1 DB_PORT DB_NAME=almutqon DB_USER=almutqon DB_PASS="$DB_PASSWORD"
export APP_ENV=local APP_URL="http://127.0.0.1:${APP_PORT}"
export VERIF_API_URL= WA_ENABLED=false CRON_SECRET=rahasia-cron-uji

(cd "$ROOT" && php database/migrate.php >/dev/null) || { echo "Migrasi gagal." >&2; exit 2; }

HASH="$(php -r 'echo password_hash($argv[1], PASSWORD_DEFAULT);' "$USER_PASSWORD")"
sql() {
    docker exec "$DB_CONTAINER" psql -U almutqon -d almutqon -v ON_ERROR_STOP=1 -qtAc "$1" >/dev/null \
        || { echo "Seed gagal: ${1:0:100}" >&2; exit 2; }
}

# Data di semua tabel agar perulangan dan query bersarang di halaman ikut berjalan.
sql "INSERT INTO users (id, member_id, staff_id, id_pengajar, name, email, password, peran, aktif) VALUES
    (1, '1000000001', '2690000001', NULL, 'Admin Uji', 'admin@uji.test', '$HASH', 'admin', 1),
    (2, '1000000002', '2690000002', 'PGJ-0002', 'Direktur Uji', 'direktur@uji.test', '$HASH', 'direktur', 1),
    (3, '1000000003', '2690000003', 'PGJ-0003', 'Pengajar Uji', 'pengajar@uji.test', '$HASH', 'pengajar', 1),
    (4, '1000000004', '2690000004', NULL, 'Koor Uji', 'koor@uji.test', '$HASH', 'koor_mubtadi', 0),
    (5, '1000000005', NULL, NULL, 'Peserta Uji', 'peserta@uji.test', '$HASH', 'user', 1)"
sql "SELECT setval(pg_get_serial_sequence('users', 'id'), 5)"
sql "INSERT INTO pendaftar (id, user_id, enrollment_id, batch_code, no_invoice, verif_token, verif_code, verif_url, verif_status,
        program, nama, nama_panggilan, jenis_kelamin, usia, whatsapp, metode, jumlah_peserta, biaya_awal, diskon_nominal, biaya,
        metode_pembayaran, kanal_pembayaran, status_pembayaran, tanggal_bayar, batas_bayar, user_email, status, catatan) VALUES
    (1, 5, '2601010001', '01', 'INV-UJI-0001', repeat('a', 64), 'ABC123', 'http://verif.test/index.php?token=aaa', 'synced',
        'offline', 'Peserta Uji', 'Uji', 'Laki-laki', 20, '08123', 'Privat', 1, 636000, 0, 636000,
        'bank', 'BSI', 'lunas', NOW() - INTERVAL '2 days', NOW() - INTERVAL '1 day', 'peserta@uji.test', 'dihubungi', 'catatan'),
    (2, 5, '2602010001', '01', '', NULL, NULL, NULL, NULL,
        'online', 'Peserta Uji', '', 'Perempuan', 21, '08123', 'Non-Privat', 1, 160000, 0, 160000,
        'ewallet', 'DANA', 'pending', NULL, NOW() + INTERVAL '2 hours', 'peserta@uji.test', 'baru', NULL),
    (3, 5, '2603010001', '01', '', NULL, NULL, NULL, 'failed',
        'dauroh', 'Peserta Uji', '', 'Banin', 22, '08123', 'Offline', 40, 3960000, 0, 3960000,
        'qris', '', 'belum', NULL, NOW() + INTERVAL '20 hours', 'peserta@uji.test', 'baru', NULL)"
sql "SELECT setval(pg_get_serial_sequence('pendaftar', 'id'), 3)"
sql "INSERT INTO program_discounts (kode, nama, tipe, nilai, program) VALUES ('HEMAT10', 'Hemat', 'persen', 10, 'semua')"
sql "INSERT INTO donasi (user_email, nama, whatsapp, jumlah, metode, kanal_pembayaran, status) VALUES
    ('peserta@uji.test', 'Donatur', '0812', 50000, 'bank', 'BSI', 'pending'),
    ('', 'Hamba Allah', '0813', 100000, 'qris', '', 'diterima')"
sql "INSERT INTO materi_kursus (id, program, judul, path_file, diunggah_oleh) VALUES
    (1, 'offline', 'Materi Uji', 'storage/materi/tidak-ada.pdf', 'Pengajar Uji')"
sql "INSERT INTO jurnal_peserta (id, user_email, pendaftar_id, pengajar_id, judul_jurnal, path_file, status_review, dinilai_oleh, dinilai_pada, nilai) VALUES
    (1, 'peserta@uji.test', 1, 3, 'Tugas Satu', 'storage/jurnal/tidak-ada.pdf', 'acc', 'Pengajar Uji', NOW(), 'A'),
    (2, 'peserta@uji.test', 1, 3, 'Tugas Dua', 'storage/jurnal/tidak-ada2.pdf', 'pending', NULL, NULL, NULL)"
sql "INSERT INTO agenda (judul, deskripsi, tanggal, jam_mulai, jam_selesai, lokasi, cakupan) VALUES
    ('Agenda Umum', 'd', CURRENT_DATE + 3, '08:00', '10:00', 'Masjid', 'global'),
    ('Kelas Offline', 'd', CURRENT_DATE + 5, NULL, NULL, '', 'offline'),
    ('Lalu', 'd', CURRENT_DATE - 5, NULL, NULL, '', 'online')"
sql "INSERT INTO absensi (pendaftar_id, tanggal, status, dicatat_oleh) VALUES
    (1, CURRENT_DATE - 1, 'hadir', 'Pengajar Uji'), (1, CURRENT_DATE - 2, 'izin', 'Pengajar Uji')"
sql "INSERT INTO perwalian (pengajar_id, pendaftar_id, program, tipe) VALUES
    (3, 1, NULL, 'privat'), (3, NULL, 'online', 'kelompok'), (2, NULL, 'dauroh', 'dauroh')"
sql "INSERT INTO jadwal_sepakatan (pendaftar_id, program, hari) VALUES (1, NULL, 'Senin,Rabu'), (NULL, 'online', 'Selasa')"
sql "INSERT INTO rpp (id, pengajar_id, materi_id, program, judul, tujuan, kegiatan, durasi, tanggal) VALUES
    (1, 3, 1, 'offline', 'RPP Uji', 't', 'k', 90, CURRENT_DATE)"
sql "INSERT INTO articles (id, judul, author, kategori, konten) VALUES (1, 'Artikel Uji', 'Admin', 'Kajian', '<p>isi</p>')"
sql "INSERT INTO password_resets (email, token, expires_at) VALUES ('peserta@uji.test', repeat('b', 64), NOW() + INTERVAL '30 minutes')"
sql "INSERT INTO verif_outbox (kind, ref_id, status, last_error) VALUES ('doc_register', 3, 'failed', 'uji')"

cd "$ROOT" && { php -d display_errors=1 -d error_reporting=-1 -d log_errors=1 \
    -S "127.0.0.1:${APP_PORT}" router.php >"$OUT/server.log" 2>&1 & }
for _ in $(seq 1 30); do
    curl -s -o /dev/null "http://127.0.0.1:${APP_PORT}/" && break
    sleep 0.3
done

BASE="http://127.0.0.1:${APP_PORT}"
token() { curl -s -b "$1" -c "$1" "$BASE$2" | grep -o 'name="csrf_token" value="[^"]*"' | head -1 | sed 's/.*value="//;s/"//'; }

# Login per peran, lalu pastikan halaman khusus peran itu terbuka (bukan redirect ke login).
login() {
    local role="$1" jar="$OUT/$1.jar" check t
    : >"$jar"
    case "$role" in
        tamu) return 0 ;;
        admin)
            t="$(token "$jar" /admin/login.php)"
            curl -s -b "$jar" -c "$jar" -o /dev/null -X POST "$BASE/admin/login.php" \
                --data-urlencode email=admin@uji.test --data-urlencode "password=$USER_PASSWORD" -d "csrf_token=$t"
            check=/admin/index.php ;;
        direktur | pengajar)
            local id; id=$([ "$role" = direktur ] && echo 2690000002 || echo pengajar@uji.test)
            t="$(token "$jar" /auth/login-pengajar.php)"
            curl -s -b "$jar" -c "$jar" -o /dev/null -X POST "$BASE/auth/login-pengajar.php" \
                --data-urlencode "identitas=$id" --data-urlencode "password=$USER_PASSWORD" -d "csrf_token=$t"
            check=$([ "$role" = direktur ] && echo /pengajar/sdm.php || echo /pengajar/index.php) ;;
        peserta)
            t="$(token "$jar" /)"
            curl -s -b "$jar" -c "$jar" -o /dev/null -X POST "$BASE/auth/login.php" \
                --data-urlencode email=peserta@uji.test --data-urlencode "password=$USER_PASSWORD" -d "csrf_token=$t"
            check=/pages/akun/profil.php ;;
    esac
    local code; code="$(curl -s -b "$jar" -c "$jar" -o /dev/null -w '%{http_code}' "$BASE$check")"
    if [ "$code" != 200 ]; then
        echo "Login $role gagal ($check -> $code); crawler dihentikan." >&2
        exit 2
    fi
}

# Semua file PHP entry point; logout dan Google OAuth dilewati agar sesi tidak putus / tidak memanggil Google.
PAGES="$(cd "$ROOT" && { echo /; find admin pengajar pages auth api -name '*.php' | sort | sed 's|^|/|'; } \
    | grep -vE '/(logout|logout-pengajar|google-login|google-callback)\.php$')"
RESET_TOKEN="$(printf 'b%.0s' $(seq 64))"
EXTRA="
/admin/data-pembayaran.php?status=pending
/admin/data-pembayaran.php?status=lunas
/pages/bayar/tunggu.php?id=1
/pages/bayar/tunggu.php?id=2
/pages/bayar/tunggu.php?enrollment_id=2601010001
/pages/bayar/struk.php?no=INV-UJI-0001
/pages/bayar/struk-pdf.php?no=INV-UJI-0001
/pages/artikel/detail.php?id=1
/pages/artikel/index.php?kategori=kajian
/pengajar/absensi.php?program=offline
/pengajar/absensi.php?program=offline&tanggal=2026-01-05
/pengajar/rekap.php?program=offline
/pengajar/rekap.php?program=offline&dari=2026-01-01&sampai=2026-12-31
/pengajar/rpp.php?lihat=1
/api/unduh-jurnal.php?id=1
/api/unduh-materi.php?id=1
/api/cron-wa-reminder.php?key=rahasia-cron-uji
/auth/reset-password.php?token=$RESET_TOKEN
"

PATTERN='Fatal error|Uncaught|Warning:|Notice:|Deprecated:|SQLSTATE|gangguan koneksi'
TOTAL=0
BAD=0
for role in tamu peserta pengajar direktur admin; do
    login "$role"
    jar="$OUT/$role.jar"
    opened=0
    ok=0
    for url in $PAGES $EXTRA; do
        before="$(wc -l <"$OUT/server.log")"
        code="$(curl -s -b "$jar" -c "$jar" -o "$OUT/body" -w '%{http_code}' "$BASE$url")"
        opened=$((opened + 1))
        TOTAL=$((TOTAL + 1))
        [ "$code" = 200 ] && ok=$((ok + 1))
        log_errors="$(tail -n +"$((before + 1))" "$OUT/server.log" | grep -cE "$PATTERN|PHP (Fatal|Warning|Notice|Deprecated)")"
        body_errors="$(grep -acE "$PATTERN" "$OUT/body")"
        if [ "$code" = 500 ] || [ "$body_errors" != 0 ] || [ "$log_errors" != 0 ]; then
            BAD=$((BAD + 1))
            printf '  MASALAH  %-9s %-60s HTTP %s\n' "$role" "$url" "$code"
            { grep -aoE "($PATTERN)[^<]{0,220}" "$OUT/body"
              tail -n +"$((before + 1))" "$OUT/server.log" | grep -E "$PATTERN|PHP "; } \
                | sed -E "s# in ${ROOT}/# in #" | sort -u | head -3 | cut -c1-260 | sed 's/^/           /'
        fi
    done
    echo "  [$role] $opened URL dibuka, $ok berstatus 200"
done

echo "Total: $TOTAL pembukaan halaman, $BAD bermasalah."
[ "$BAD" = 0 ]
