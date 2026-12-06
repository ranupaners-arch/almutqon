# Perintah singkat untuk pengembangan lokal. Ketik `make` untuk daftar perintah.
.PHONY: help setup dev stop db test reset
.DEFAULT_GOAL := help

LOGIN_FILE ?= $(or $(ALMUTQON_DEV_LOGIN_FILE),$(HOME)/.almutqon-dev-login)

help:
	@echo "make setup       - sekali di awal: .env, database (Docker), migrasi, akun admin lokal"
	@echo "make dev         - nyalakan database dan server (Ctrl+C untuk berhenti)"
	@echo "make stop        - matikan database (data tetap tersimpan)"
	@echo "make db          - masuk ke psql"
	@echo "make test        - lint semua file PHP lalu crawler halaman (database sementara sendiri)"
	@echo "make reset YA=1  - HAPUS semua data database lokal lalu setup ulang (.env dipertahankan)"

setup:
	@scripts/dev-setup.sh

dev:
	@scripts/dev-start.sh

stop:
	@docker compose stop

db:
	@docker compose exec $$([ -t 0 ] || echo -T) db sh -c 'psql -U "$$POSTGRES_USER" -d "$$POSTGRES_DB"'

test:
	@echo "Lint PHP..."
	@gagal=0; for f in $$(find . -name '*.php' -not -path './.git/*' -not -path './release/*'); do \
		php -l "$$f" >/dev/null 2>&1 || { php -l "$$f"; gagal=1; }; \
	done; [ $$gagal -eq 0 ] && echo "    semua file PHP lolos lint"; [ $$gagal -eq 0 ]
	@tests/crawl-halaman.sh

reset:
	@if [ "$(YA)" != "1" ]; then echo "Ini menghapus SEMUA data database lokal (akun, pendaftar, artikel, dll). Jalankan: make reset YA=1"; exit 1; fi
	@docker compose down -v
	@rm -f "$(LOGIN_FILE)"
	@scripts/dev-setup.sh
