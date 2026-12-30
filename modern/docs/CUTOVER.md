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
