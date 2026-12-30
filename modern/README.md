# Al-Mutqon 2.0 — Laravel migration pilot

Laravel 13, PHP 8.3+, PostgreSQL 16, Blade, Livewire 4 and Tailwind CSS 4. This is a separate application in modern/, not the production entry point. The legacy release builder excludes it. The original SQL migration runner still owns the database schema.

## Local development

Use a disposable PostgreSQL database. Apply the original SQL migrations from the repository root as described in the legacy README. Then:

    cd modern
    cp .env.example .env
    # Set disposable DB_DATABASE, DB_USERNAME and DB_PASSWORD.
    composer install
    npm ci
    npm run build
    php artisan key:generate
    php artisan serve --host=127.0.0.1 --port=8002

Visit /up, /api/v1/programs, / and /login. /up checks application boot, not database readiness. Use test-only accounts. Finance writes require FINANCE_PILOT_ENABLED and must never be enabled on the live database while legacy writers operate.

## Tests and status

GitHub Actions runs the existing identity/concurrency checks, Laravel feature suite on disposable PostgreSQL, and asset build. For local testing use modern/scripts/test-pilot.sh with its isolated test environment (see script and workflow). Never run destructive Laravel migration commands against the existing database.

Implemented and tested: catalog, identity adapter, legacy password login and role checks, pricing/enrollment service, payment confirmation/cancellation with outbox, protected receipt, student/teacher dashboards, private academic downloads, teacher material management, assignment workflow, grading, RPP, attendance and attendance reporting with agreed schedules, paid-scope interactive month calendar, admin-only agenda management, staff-visible/director-managed mentoring, director-only SDM performance controls, plus authenticated profile settings (name, avatar and email); public Livewire catalog and gated finance forms. The independent Verif Laravel pilot preserves the original document and staff HTTP APIs, public lookup and signed PDF downloads.

See docs/MIGRATION.md for the scope, verified revisions and missing feature parity. Profile email changes follow the existing email/password rule; avatar storage remains an internal pilot pending deployment-specific public asset configuration. See docs/CUTOVER.md for staging and rollout gates. Do not deploy as a replacement until these gates pass.
