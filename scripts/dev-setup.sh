#!/usr/bin/env bash
# scripts/dev-setup.sh — siapkan lingkungan lokal: .env, PostgreSQL (docker compose),
# migrasi, preflight, dan satu akun admin lokal.
#
# Pakai:  make setup   (atau scripts/dev-setup.sh)
# Aman diulang: .env yang sudah ada tidak ditimpa, migrasi hanya menjalankan yang belum,
# dan akun admin hanya dibuat bila belum ada akun admin sama sekali.
#
# Opsional lewat environment:
#   ALMUTQON_DEV_LOGIN_FILE=~/.almutqon-dev-login   tempat email dan password admin lokal disimpan
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "${ROOT}"
LOGIN_FILE="${ALMUTQON_DEV_LOGIN_FILE:-${HOME}/.almutqon-dev-login}"
ADMIN_EMAIL="admin@almutqon.local"

gagal() { echo "GAGAL: $*" >&2; exit 1; }
env_value() { grep -E "^$1=" .env | tail -1 | cut -d= -f2- | sed -E "s/^\"(.*)\"$/\\1/; s/^'(.*)'$/\\1/"; }
port_terpakai() { ss -ltn 2>/dev/null | awk '{print $4}' | grep -qE "[:.]$1$"; }

for cmd in docker php openssl; do
    command -v "${cmd}" >/dev/null || gagal "'${cmd}' tidak ditemukan."
done
docker info >/dev/null 2>&1 || gagal "Docker tidak berjalan. Coba: sudo systemctl start docker"
php -m | grep -qx pdo_pgsql || gagal "Extension PHP pdo_pgsql belum aktif."

echo "1/5 Menyiapkan .env..."
if [[ -f .env ]]; then
    echo "    .env sudah ada, dipakai apa adanya."
else
    (umask 077; sed -E "s/^DB_PASS=.*/DB_PASS=$(openssl rand -hex 16)/" .env.example > .env)
    echo "    .env dibuat dari .env.example dengan password database acak."
fi

DB_PORT="$(env_value DB_PORT)"
DB_PORT="${DB_PORT:-5432}"
APP_PORT="$(env_value APP_URL | sed -nE 's|.*:([0-9]+)/?$|\1|p')"
[[ "${APP_PORT}" =~ ^[0-9]+$ ]] || gagal "Tidak bisa membaca port dari APP_URL di .env (contoh: APP_URL=http://localhost:8000)."

echo "2/5 Menyalakan PostgreSQL (port ${DB_PORT})..."
if [[ -z "$(docker compose ps -q db 2>/dev/null)" ]] && port_terpakai "${DB_PORT}"; then
    gagal "Port ${DB_PORT} sudah dipakai program lain. Ganti DB_PORT di .env (mis. 5435), lalu jalankan make setup lagi."
fi
docker compose --progress quiet up -d --wait db || gagal "Database gagal menyala. Cek: docker compose logs db"

echo "3/5 Menjalankan migrasi..."
php database/migrate.php | grep -vE '^\[done\]' || true

echo "4/5 Memeriksa kebutuhan runtime..."
PREFLIGHT="$(mktemp)"
if ! php tools/preflight.php --database >"${PREFLIGHT}" 2>&1; then
    grep -E '^FAIL' "${PREFLIGHT}" >&2 || cat "${PREFLIGHT}" >&2
    rm -f "${PREFLIGHT}"
    gagal "Preflight gagal (lihat baris FAIL di atas)."
fi
rm -f "${PREFLIGHT}"

echo "5/5 Menyiapkan akun admin lokal..."
LOGIN_PASS="Lokal$(openssl rand -hex 4)9"
HASIL="$(php -r '
    require "config/database.php";
    require "config/identity.php";
    if ((int) $pdo->query("SELECT COUNT(*) FROM users WHERE peran = '\''admin'\''")->fetchColumn() > 0) {
        echo "ada";
        exit;
    }
    $pdo->prepare("INSERT INTO users (member_id, name, email, password, peran, aktif) VALUES (?, ?, ?, ?, '\''admin'\'', 1)")
        ->execute([generate_member_id($pdo), "Admin Lokal", $argv[1], password_hash($argv[2], PASSWORD_DEFAULT)]);
    echo "dibuat";
' "${ADMIN_EMAIL}" "${LOGIN_PASS}")"
if [[ "${HASIL}" = "dibuat" ]]; then
    (umask 077; printf 'Email: %s\nPassword: %s\nLogin: http://localhost:%s/admin/login.php\n' \
        "${ADMIN_EMAIL}" "${LOGIN_PASS}" "${APP_PORT}" > "${LOGIN_FILE}")
    echo "    Akun admin dibuat. Email dan password disimpan di ${LOGIN_FILE}"
else
    echo "    Sudah ada akun admin, tidak membuat akun baru."
fi

echo
echo "SELESAI."
echo "  Jalankan aplikasi : make dev"
echo "  Buka di browser   : http://localhost:${APP_PORT}"
echo "  Login admin       : http://localhost:${APP_PORT}/admin/login.php"
if [[ -f "${LOGIN_FILE}" ]]; then
    echo "  Email & password  : cat ${LOGIN_FILE}"
fi
