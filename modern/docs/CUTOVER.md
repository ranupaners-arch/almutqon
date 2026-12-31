# Staging and cutover checklist (not yet executed)

1. Freeze scope against a route/action inventory of both legacy applications. Verify each role, write, download and legacy URL; missing parity blocks replacement.
2. Provision separate staging origins and disposable PostgreSQL copies. Anonymize private data. Do not use production credentials, SMTP, WhatsApp or payment channels; use fakes or sandbox endpoints. Verify PHP extensions, Composer and Node compatibility, build from lockfiles, and publish only modern/public.
3. Rehearse backup and restore for PostgreSQL plus private documents, avatars and materials. Keep existing IDs, sequences, invoice numbers, verification tokens/URLs and signing keys intact at actual cutover; never commit credentials. Staging uses its own keys.
4. Compare counts, totals and representative records, including old email-linked enrollments and receipts with failed/missing PDFs. Verify student/staff ownership and inactive accounts. Review rate limits, CSRF, cookies, private storage, audit logging and session invalidation. Verify concurrent registration, payment confirm/cancel and Verif retry/recovery; avoid parallel legacy/new finance writers.
5. Complete feature parity and browser/mobile/accessibility acceptance testing, including account recovery, notifications, remaining teacher/admin/director functions, Verif human staff dashboard and QR scanning. Verify the original HTTP contract and real-client integration on staging.
6. Require owner approval and a maintenance window before switching any production entry point. Take a fresh backup, stop conflicting workers/writers, reconcile pending outbox entries and switch one service at a time with smoke tests. Keep FINANCE_PILOT_ENABLED=false until approved.
7. Rollback: stop new writes/workers, preserve audit and outbox changes, reconcile data written since switch, and return routing to legacy. Restore database/files only as a coordinated last resort after evaluating data loss. Re-test existing verification URLs and receipts.

No live server, production data, DNS or secrets have been accessed or modified by this checklist.

## Additional staging checks

- Compare old public URL inventory, metadata, canonical tags, indexing and redirects, including PHP-style paths. Preserve IDs and verify payment, invoice, certificate, PDF and QR links against both applications using synthetic fixtures. Keep Verif independent.
- Keep PARTICIPANT_RECOVERY_ENABLED=false until an isolated exercise with a trusted APP_URL and captured mail. Verify expiry, replay, competing requests, session invalidation, and that staff stay on the synchronized legacy path. Disable the flag and reconcile outstanding tokens before routing back. Never run both recovery writers simultaneously.
- Validate role navigation, staff deactivation, failure-only login limits and photo QR fallback on mobile. Confirm web server sends legacy-style .php routes to Laravel in staging only. No production routing or DNS changes are authorized by this checklist.


## Final pilot verification and cutover status

| Area | Evidence-based state |
|---|---|
| Al-Mutqon WhatsApp checkpoint | `9c8d427803b5d8ce3d82cc207af2abf5bdf56028`; Actions run #97 (52880331346) passed. It covers the synthetic-testable, default-off outbox described below; no provider or scheduler was exercised. |
| Verif Laravel pilot | Separate branch HEAD `372754465398035470a04a9ef87f026d76197666`; Actions run #88 (52881447400) passed, including offline scanner tests. This is CI evidence only; this is not browser or staging acceptance. |
| Browser/UI acceptance | Not run. This verification environment has no running Laravel/legacy app and no PHP/Composer runtime to launch one. Chromium alone cannot exercise the application. CI feature tests do not establish mobile viewport, accessibility, deployed routing or real storage behavior. |

The code and CI cover the Laravel pilot areas listed in MIGRATION.md and the Verif pilot described in its README, including public verification and staff/operator flows. They do not establish complete legacy parity. Admin journal/export and staff management now have gated Laravel pilots. WhatsApp registration, payment and reminder outbox handling are implemented with synthetic transport tests and remain disabled by default; real provider delivery, worker scheduling, ambiguous-response reconciliation and delivery parity remain unverified. Exact legacy URL/metadata behavior, responsive layout/accessibility and deployed private/public file paths still need staging review. Public institution/program/articles, participant payment instructions/status and manual donation flows now have migration pilot routes and synthetic feature tests, but their content, reconciliation, payment targets and storage still require isolated staging review. Reconcile the full role/action inventory before replacing any legacy entry point.

Google OAuth remains disabled by default. Existing password-account linking requires a fresh password check and an explicit link action; the callback rechecks the same active account and verified matching email, expires approval after five minutes and rejects a Google identity owned by another account. Synthetic tests use a fake provider; no live provider was contacted. Finance writes and outbound notifications remain gated. No live email, WhatsApp, payment, production database or production server was used.

Before cutover, run the browser, storage, URL, accessibility, reconciliation and rollback exercises above on isolated staging with synthetic/anonymized data and sandbox providers. Rollback remains: stop new writes and workers, preserve audit/outbox, reconcile writes made since switch, then route back to legacy; restore database/files only as a coordinated last resort after evaluating data loss. These pilot results do not authorize deployment.


## Public pages and articles pilot
Branch `migration/laravel-foundation` adds `/tentang`, `/program/{offline,online,dauroh}`, and `/artikel`, plus legacy-compatible `/pages/tentang/index.php`, `/pages/program/{offline,online,dauroh}.php`, `/pages/artikel/index.php`, and `/pages/artikel/detail.php?id=...`. Articles filter by category, paginate six at a time, and provide description, canonical and Open Graph metadata. Admin article actions are limited to legacy create/list/delete and require an active admin role. Writes validate fields and cover MIME/size; stored content removes executable tags, unsafe URL schemes and event attributes.

The legacy `articles` schema has no publication/draft column: PHP publishes on save while unsent editor text stays in browser local storage. This pilot preserves immediate publication. Synthetic feature tests cover public visibility, legacy URLs, sanitization, admin denial, validation, publication on POST and deletion. No persisted draft or edit action was added. Institution/program copy is an initial parity pass and still needs content review; image URL, responsive layout and exact metadata need staging review. Admin journal review and legacy admin journal list/download plus private material CRUD now have a pilot; material writes remain disabled by default. Legacy-compatible accepted-donation and paid-payment CSV exports are admin-only and also disabled by default.


## Donation and payment instruction pilot
Manual donation GET/POST is behind both `FINANCE_PILOT_ENABLED` and `MANUAL_PAYMENT_INSTRUCTIONS_ENABLED` (both default off). Unset account targets are never shown. The form validates the legacy minimum Rp10,000, methods/channels and creates a pending row; the legacy three-digit unique suffix is shown as transfer total but not added to the donation principal. Admin can read donation records; accept/delete writes remain behind the finance gate. Payment instructions/status are owner-checked and use the same 24-hour deadline fallback as legacy; account-target data must be supplied only in isolated test/staging config.

Participant enrollment history and legacy `/pages/bayar/tunggu.php?id=...` are now routed through authenticated ownership checks. Admin enrollment listing/search and contact status are available; payment confirm/cancel remain gated and use the existing service/outbox path. CI uses synthetic amounts/targets and its disposable PostgreSQL database. No bank transfer, provider call, notification or live data was used. Reconcile fee rules, QR assets, exact legacy copy and storage/URL behavior on staging before considering activation.


## Admin journal and export pilot
`/portal/admin/jurnal` provides the legacy journal review list, pending count and private course materials; admins can download any journal. Material add/delete requires `ADMIN_ACADEMIC_WRITES_ENABLED=false` by default. Accepted-donation and paid-payment CSV downloads preserve the legacy UTF-8 BOM, semicolon delimiter, labels, column order and amount-as-number format; they require the active admin role and `ADMIN_EXPORTS_ENABLED=false` by default. Synthetic tests cover admin denial, downloads, private material cleanup and exact CSV payloads. Admin staff provisioning, promotion, activation/revoke, one-time password reset and deletion now have a gated Laravel pilot. It keeps legacy ID allocation and Verif v1 action fields; failed upsert/toggle/delete sync is retried from a password-free outbox snapshot. Reset sends the hash first and leaves the local hash unchanged on Verif rejection. Director sync remains manual except linked ID rename, matching the legacy and Verif rules.


## WhatsApp notification checkpoint
Registration and successful-payment events are enqueued transactionally; reminder candidates retain the legacy 0–3 hour window and are only queued when explicitly invoked. Tests use a fake transport and synthetic rows. No transport to a WhatsApp provider is configured, no cron or scheduler was installed, and the default gate remains off. Explicit provider-confirmed retryable failures can retry; ambiguous responses and abandoned `processing` claims require manual reconciliation. Real provider semantics, message delivery, and staging UI/URL behavior remain unverified.
