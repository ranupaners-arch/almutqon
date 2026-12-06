#!/usr/bin/env bash
# scripts/dev-start.sh — nyalakan database lokal, jalankan migrasi yang belum, lalu server PHP.
# Pakai:  make dev   (hentikan server dengan Ctrl+C; database tetap menyala, matikan dengan make stop)
# Port server diambil dari APP_URL di .env.
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "${ROOT}"

gagal() { echo "GAGAL: $*" >&2; exit 1; }

[[ -f .env ]] || gagal ".env belum ada. Jalankan 'make setup' terlebih dahulu."

docker compose --progress quiet up -d --wait db || gagal "Database gagal menyala. Cek: docker compose logs db"
php database/migrate.php | grep -E '^Menjalankan' || true

PORT="$(grep -E '^APP_URL=' .env | tail -1 | sed -nE 's|.*:([0-9]+)/?$|\1|p')"
[[ "${PORT}" =~ ^[0-9]+$ ]] || gagal "Tidak bisa membaca port dari APP_URL di .env (contoh: APP_URL=http://localhost:8000)."
if ss -ltn 2>/dev/null | awk '{print $4}' | grep -qE "[:.]${PORT}$"; then
    gagal "Port ${PORT} sudah dipakai (mungkin server ini sudah jalan di terminal lain). Hentikan server itu dulu, atau ganti port di APP_URL."
fi

echo "Aplikasi: http://localhost:${PORT}  (Ctrl+C untuk berhenti)"
exec php -d upload_max_filesize=12M -d post_max_size=14M -S "127.0.0.1:${PORT}" router.php
