# Al-Mutqon 2.0 — Laravel pilot (phase 1)

Laravel 13 / PHP >= 8.3 / PostgreSQL 16. This is a separate, local/staging
application, not the new production entry point. No legacy routes or
write operations have been moved yet. The legacy release builder excludes
this directory. Keep it outside the legacy public root in deployed environments.

## Local development

Use a disposable PostgreSQL database, never production. From the repository
root, follow the existing README to configure a local .env, start Docker
Compose and run php database/migrate.php. The original SQL migration
runner remains the sole owner of the existing schema.

Then:

    cd modern
    cp .env.example .env
    # Set DB_DATABASE / DB_USERNAME / DB_PASSWORD to match local legacy
    # DB_NAME / DB_USER / DB_PASS. Do not reuse production secrets.
    composer install
    php artisan key:generate
    php artisan serve --host=127.0.0.1 --port=8002

Check GET http://127.0.0.1:8002/up and
GET http://127.0.0.1:8002/api/v1/programs.
The health endpoint tests framework boot, not database readiness.
The catalog returns only active program_prices rows, with integer rupiah
amounts and null optional fields. It intentionally does not reproduce
the legacy pricing fallback, discount or enrollment calculation yet.
A database failure must not silently expose stale fallback prices.

## Tests

Run composer test in modern/ after applying the legacy SQL migrations
to a disposable local database. Existing identity and concurrency tests
still run from the repository root. The pilot test reads program_prices
and verifies GET output plus rejection of POST. Do not run Laravel
destructive migration commands against the shared legacy schema.

The pilot uses no authentication or customer data endpoints. Use a
least-privilege read-only PostgreSQL account if connecting to a staging copy.
Do not route public production traffic to the pilot.
Use modern/public as the only document root on a separately configured
server; never publish modern/ itself, vendor, config or .env.
Composer lockfile must be generated and committed after a successful
dependency resolution before a reproducible deployment.

## Next migration gates

1. Confirm VPS PHP version/extensions; install dependencies and pass pilot tests.
2. Add regression fixtures for pricing, discounts, enrollment and identity IDs.
3. Port identity and enrollment services preserving PostgreSQL transactions.
4. Migrate authentication/authorization, preserving password hashes and roles;
   plan session transition explicitly.
5. Port payment/invoice, notifications and Verif outbox with contract tests.
6. Port public pages and then portal; implement Livewire/Tailwind after
   backend parity and design review.
7. Rehearse backup, staging data reconciliation and rollback before cutover.
8. Keep Verif as an independent service and preserve all existing API paths,
   tokens, verification URLs and QR codes. No Verif changes in this phase.

References: https://laravel.com/docs/13.x/releases,
https://laravel.com/docs/13.x/routing,
https://laravel.com/docs/13.x/database.
