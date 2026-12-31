# Migration ledger — Al-Mutqon 2.0

Status is evidence-based: committed does not mean runtime-verified.
No production deployment, database mutation or merge to main is authorized
by this ledger. Verif is a separate migration stream.

| Stage | Current state | Exit criteria |
|---|---|---|
| Foundation / catalog | Committed | Composer resolution, health and PostgreSQL catalog test pass |
| CI | First pilot run passed (52768565676) | GitHub Actions green on disposable PG16 |
| Identity | Adapter passed CI (52769470232) | Existing ID, sequence, rollback, concurrency tests pass |
| Auth / roles | Password login and role pilot passed CI (52769906052) | Guest, inactive, wrong-role and ownership denial tests |
| Enrollment / finance | Enrollment CI passed; internal payment service passed CI (52771626446) | Legacy price, discount, invoice and payment parity |
| Integration | Verif receipt retry/client contract and Laravel email pilot passed CI; WhatsApp registration, payment and reminder events now use a synthetic-testable outbox, gate off by default | Provider adapter/idempotency contract, outage reconciliation and PDF parity remain pending |
| Portal | Interactive student calendar, admin agenda, mentoring and director SDM pilots passed CI #73 (615fc59) | Wider student/teacher parity and staging |
| Staging | Pending | Browser/device, storage paths and accessibility on disposable staging |
| Verif | Public lookup, document/staff API, operator UI and QR camera/photo/manual pilots passed in separate repo | Separate CI contract passes; secure-context, device, MIME, visual and accessibility acceptance remain staging-only |
| Cutover | Pending | Rehearsed rollback, backups, reconciliation and owner approval |

## Route and module parity snapshot

This matrix reflects the PHP handlers and Laravel routes currently in the branch.
“Staging” means code and CI exist but deployment-specific behavior still needs a
non-production browser/storage check.

| Module | State | Evidence / remaining |
|---|---|---|
| Guest registration and portal login | CI pilot | `/register` creates user accounts; `/portal/peserta/daftar` preserves legacy enrollment fields and BSI/BRI/KROM/SEABANK, QRIS, and ShopeePay/DANA/GoPay channel validation behind the finance pilot. Google login/link pilot is implemented and fake-provider tested, but disabled by default. |
| Participant dashboard/profile/material/task | Partial | `/portal/peserta`, `/portal/profil`, protected downloads and task workflows are tested; payment workflow remains gated. |
| Participant calendar | CI pilot | `/portal/peserta/kalender` includes month navigation and only global plus paid-program events; real device layout remains staging-only. |
| Teacher materials/tasks/RPP/attendance/report | CI pilot | `/portal/pengajar/*` supports tested workflows; assignment scope is stricter for staff than legacy generic journal download. |
| Teacher agenda | Read-only parity | `/portal/pengajar/agenda` shows all upcoming scopes; agenda writes belong to admin. |
| Admin agenda | CI pilot | `/portal/admin/agenda` is admin-only for add/delete; synthetic tests check role, scope and data. |
| Mentoring | CI pilot | `/portal/pengajar/perwalian` is visible to staff; only director can assign/revoke, with active-staff and paid-private target checks. |
| SDM/performance | CI pilot | `/portal/direktur/sdm` is director-only and preserves self-account protection; broader audit trail is not added because the PHP handler has none. |
| Payment and notifications | Gated / staging | Payment writes and outbound email/WhatsApp remain off by default. WhatsApp outbox enqueue, preview, fake acceptance, definite retry and ambiguous-result reconciliation are covered by synthetic tests; no provider worker or schedule is installed. Concurrent writers and remote recovery need staging reconciliation. |
| Mobile, filesystem and cutover | Staging / decision | CI uses disposable PostgreSQL and synthetic files; no production routes, storage, SMTP or devices were tested. |

## Dashboard inventory and migration mapping

Keep existing design identity (forest green #166534, amber #F59E0B,
Plus Jakarta Sans, Material Symbols); extract reusable Blade shell and
components first, then Livewire where interaction requires it.

| Existing path | Target feature | Compatibility requirement |
|---|---|---|
| pages/akun/materi.php | Student home/materials | Paid enrollments, attendance percentages, private downloads |
| pages/akun/unggah-tugas.php | Assignment upload | Ownership, program eligibility, file validation |
| pages/akun/riwayat-tugas.php | Assignment history | Self-only records, review grades, hide not delete |
| pages/akun/kalender.php | Student calendar | Global + paid-program agenda list and interactive month grid |
| pages/akun/pendaftaran-saya.php | Enrollment/payment | user_id or legacy email only when user_id IS NULL |
| pages/akun/profil.php | Profile/account | Existing IDs, avatar, email sync, password hashes |
| pengajar/index.php | Teacher home | Existing four stats and quick actions; label global scope |
| pengajar/agenda.php | Academic agenda | Role checks before writes |
| pengajar/materi.php | Materials management | Private storage and download authorization |
| pengajar/tugas.php | Assignment review | Assignment scope and grade/review parity |
| pengajar/absensi.php | Attendance | Paid participants, valid status, upsert participant/date |
| pengajar/rekap.php | Attendance report | Staff role and appropriate data scope |
| pengajar/wali.php | Mentoring | Staff list; director-only assignment/revocation; paid private participant |
| pengajar/rpp.php | Lesson plans | Staff read/create, owner or director delete |
| pengajar/sdm.php | HR/performance | Director-only aggregates and access toggle; self-toggle denied |
| layouts/akun-header.php / layouts/pengajar-header.php | Shared portal shell | Role-aware navigation, theme, responsive sidebar |

Inventory is not proof of every implementation detail. Audit each write
handler and download API before migration. Current teacher dashboard metrics
are organization-wide; don't silently reinterpret them as per-teacher metrics.
Keep legacy links working until explicitly switched. Multi-role memberships
and class-level scopes require a separate schema/authorization decision.

## Security migration gates

Authenticate before any handler executes, not only inside a layout.
Reload active account and role from the database; deny on failure.
Enforce ownership and paid-enrollment access in server policies.
Do not expose IDs as authentication secrets; NFC tokens must be revocable.
Verify legacy password hash compatibility before changing auth or staff sync.

## Verif boundary

Keep separate database and app. Preserve /api/v1/dokumen.php and
/api/v1/staf.php, Bearer authentication, action/field names, legacy
code_6digit alias, verification URLs, HMAC-protected PDF downloads,
document lifecycle, audit logs and staff sync. Run both repositories'
contract suites before cutover. No live API calls during tests.

## Identity transition

The Laravel IdentityService calls the existing config/identity.php with the same PostgreSQL PDO connection inside a Laravel-owned transaction. This avoids two generators issuing divergent IDs. Allocation is internal only and must be persisted in the same transaction by the caller; existing unique constraints remain authoritative. Retry a member-ID collision at the transaction boundary. Feature tests verify formats, member immutability and rollback on a disposable test database. The legacy concurrency suite remains part of CI. Participant registration and admin staff creation are gated Laravel pilots; standalone generator replacement is not needed for the shared-ID contract.

## Auth pilot

Uses the existing users table, explicit password_verify without rehash or Verif sync writes, Laravel session isolation, active-account checks on each protected request, and strict role routing. Single existing role is preserved. Participant registration and recovery pilots are present. Google login/callback routes are fake-provider tested and disabled by default. The Socialite adapter uses normal web-session state handling and requires a verified Google email; it creates only active participant accounts and rejects inactive linked identities. Existing accounts with matching email are never auto-linked. No multi-role schema or legacy SSO is introduced. Pilot routes are not production dashboards. Local HTTP only uses SESSION_SECURE_COOKIE=false; production HTTPS must use true. Default cache and sessions use files for local single-server use; distributed rate limiting must be configured before production.

## Google OAuth pilot

OAuth routes use the Laravel Socialite adapter boundary and remain disabled through `GOOGLE_OAUTH_ENABLED=false`. Feature tests substitute a fake provider and synthetic identities; no request is sent to Google. Composer 2 in the disposable migration CI resolved `laravel/socialite:^5.33` with `--no-scripts --no-plugins --update-with-dependencies --minimal-changes`; it added only Socialite and four transitive packages without changing existing locked versions. The regular workflow was restored after the artifact was retrieved. CI installs from the committed lock and initializes the Google driver offline using synthetic config; fake-provider tests cover the HTTP redirect and callback without contacting Google. No provider credentials or requests are used. Existing password accounts require a fresh password check followed by an explicit link action; the callback rechecks approval age, active same account, verified email ownership and cross-account conflicts. This owner-selected proof flow is fake-provider tested and remains disabled until isolated staging/provider configuration.

## Enrollment pilot

Pricing uses active database rows, preserves normal per-session and dauroh per-person calculations, and rejects disabled/missing catalog entries instead of charging stale fallback prices. Discount eligibility and consumption are locked in one registration transaction. Existing legacy writes still have a separate race; do not enable concurrent production writers until legacy flow is patched or cut over. Registration is available only behind FINANCE_PILOT_ENABLED=false by default, with a 24-hour deadline and no invoice before payment. Enrollment and payment email notices use Laravel notifications behind NOTIFICATIONS_EMAIL_ENABLED=false by default; tests enable the flag only with Notification::fake(). No real email or WhatsApp provider is contacted. A separate WhatsApp outbox queues registration and confirmed-payment events only when its existing false-by-default gate is enabled; no provider transport or reminder schedule is installed. Payment confirmation, invoice issuance and Verif outbox writes remain gated by the finance pilot. Tests cover catalog parity, discount exhaustion, server-side pricing and ownership fallback. Channel normalization and remaining legacy validation must be checked before public integration.

## Payment and dashboard pilot

Internal payment service checks active admin, preserves amount and invoice on repeated confirmation, and atomically inserts an existing Verif outbox job. No public payment write route. Re-payment of a previously verified cancelled invoice is intentionally blocked until remote restore/reconciliation is implemented. Existing Verif worker is not yet validated for concurrent confirm/cancel, partial upload or remote outages; WhatsApp tests cover only the fake transport boundary. Legacy and modern payment writers must not run concurrently. Read-only Blade dashboards now query real paid-enrollment materials, attendance, agenda, assignments and teacher organization-wide statistics. Several entry points remain partial. Admin agenda, mentoring and SDM are now in the pilot; public writes and production cutover remain gated.

## Verif receipt reliability

A create response must contain a valid token/code/URL and active status. PDF replacement failures remain failed and queued even when a remote token already exists. Retry workers skip only synced documents. A regression test uses a fake transport, no network. Existing synced documents that lack PDFs need a separate reconciliation audit; concurrent confirm/cancel and remote recovery are not yet production-certified.

## Academic workflow

Laravel pilot now supports teacher material listing and upload with the legacy 10 MB PDF/DOC/DOCX checks, private storage and staff attribution, alongside private material and assignment download, assignment upload/hide, scoped grading, RPP create/delete, attendance upsert, and attendance reporting with program/participant agreed weekdays. Staff assignment access is stricter than legacy generic journal downloads. RPP material must match program; invalid attendance rows reject the whole batch. Tests cover staff-only material management, MIME rejection, private storage, attendance report paid-student scope and schedule updates, ownership, grade and paid enrollment denial. Upload filesystem cleanup on rollback is implemented, but crash recovery and real storage fixtures require staging validation. No production routing changes.

## Frontend and finance portal

Livewire 4 and Tailwind 4 CLI are introduced for a public catalog pilot with reactive program filtering; the rest of portal Blade views keep their shared shell. Finance portal provides internal enrollment and admin confirm/cancel forms, disabled by default via FINANCE_PILOT_ENABLED. Receipts require ownership/admin and paid state. Payment instructions/status now have owner checks and synthetic tests. Outbound email/WhatsApp and live processing stay gated; WhatsApp has no real provider adapter or scheduled worker. CI builds CSS using npm ci; Composer and npm lockfiles are committed and validated (52776531611).

## Validated checkpoint — 2026-12-30

- Almutqon tested revision `4239e520e802cf8dfa522c872ab5ffe930c33e3b`, CI 52776531611.
- Verif tested revision `29bed81c9fe7ac0e7f6a673e4ccbc27cca79111a`, CI 52776614248: original HTTP contract 50/50 against Laravel and actual client contract 5/5.
- Both migration branches are separate from main and production. This is not feature-complete or approved for cutover.
- Remaining code gaps should be resolved from the PHP route/action inventory; this checkpoint does not claim complete parity. Google real-provider configuration, WhatsApp provider contract/worker, full delivery reconciliation, browser/mobile/accessibility/storage behavior, legacy ownership reconciliation, Verif staff UI and continuous camera QR are implemented and CI-tested; real device permissions, MIME behavior, responsive layout and accessibility remain staging acceptance. Staging must also exercise concurrent/outage and rollback behavior. Smart Card NFC, Midad and multi-role remain outside migration scope.

## Director overview pilot

/portal/direktur now shows read-only global registration counts following admin/index.php payment filters. Counts represent registrations, not unique users. The existing director role gate remains separate from admin. Academic work links back to the shared teacher dashboard. Director HR aggregates and access toggle are implemented with self-toggle denial; detailed reports beyond the legacy aggregates remain pending.

## Participant registration pilot

/login links to /register. Guest form uses the shared member sequence, bcrypt and session rotation. Compared with auth/register.php this is a Laravel form redirect, not a legacy JSON replacement. Require six characters and reject passwords above bcrypt's 72-byte limit. Existing unlinked enrollment emails require assisted verification because legacy ownership falls back to email. Complete email verification and concurrent ownership reconciliation before rollout. OAuth linking and participant recovery pilots exist but remain disabled by default; legacy email-linked ownership still needs assisted verification and rollout reconciliation.

## Account profile pilot

/portal/profil allows any authenticated active role to update the legacy name,
avatar, and email fields. Avatar uploads accept JPEG, PNG, or WebP up to 1 MB,
use random names, and remove replaced files only after the database update.
Email changes preserve the legacy current-password check for password accounts,
allow blank current password for Google accounts, normalize to lowercase, and
reject duplicate or unchanged addresses. Tests use temporary storage and
synthetic accounts; the chosen public avatar root still needs staging validation.

## Teacher and admin calendar

/portal/pengajar/agenda follows pengajar/agenda.php: read-only, all scopes, today onward, 50 upcoming items. Student calendar visibility remains limited to global and paid programs. `/portal/admin/agenda` now supports tested admin-only create/delete, and `/portal/peserta/kalender` has month navigation and a monthly grid in CI; device layout remains staging-only.

## Recovery and checkpoint evidence

- Almutqon b481a23, Actions 52847965859: 22 tests, 190 assertions including participant registration, director overview and teacher agenda. Verif 04c990c, Actions 52848199129: 6 tests, 102 assertions plus legacy and cross-repository contracts, staff session and QR photo UI. Verif remains a separate application.
- Participant recovery adds Laravel GET/POST handlers at the legacy paths with 30-minute, single-use password_resets records. Disabled by default. Tests fake on-demand mail. Staff recovery remains on the synchronized legacy path. Google OAuth uses Socialite and the owner-selected fresh-password link flow, but stays disabled until staging/provider setup; fake-provider tests cover the boundary.

## Future direction outside migration scope

The shared portal domain is undecided. Multiple roles, Smart Card NFC/QR attendance, Academic Intelligence and Midad Studio curriculum review are future work, separate from legacy parity and from existing document verification QR links.


## Student calendar pilot
The authenticated participant calendar lists upcoming agenda rows for global scope and each paid program, including legacy email-owned enrollments only when `user_id IS NULL`. The month grid and navigation are covered by CI role tests; device layout and date/time display remain staging-only.


## Admin journals and exports
The admin journal page preserves task review visibility, download access and material management. Material mutation and CSV export are separately gated off by default. CSV exports include accepted donations or paid enrollments using the legacy spreadsheet format. Tests use only synthetic records and private temporary files. Admin staff list and gated add/promote, activate/revoke, reset and delete actions are implemented with synthetic Verif transport tests. The Verif v1 API was not changed. Verif writes and admin staff writes default off; staff_sync outbox payloads omit password fields. Director non-rename sync remains manual. Browser/staging review is still pending.


## WhatsApp notification pilot
Legacy registration and admin payment confirmation now enqueue their corresponding messages in the same database transaction as the business change. A separate `whatsapp_outbox` is used because the existing `verif_outbox` worker only handles document and staff operations. Reminder selection preserves the legacy unpaid/pending status, future deadline through the next three hours, and empty `wa_reminder_at` marker. Repeated enqueue uses a stable unique event key.

The existing `NOTIFICATIONS_WHATSAPP_ENABLED` gate remains false by default. No provider adapter is registered, no cron or Laravel schedule was added, and feature tests inject an in-memory fake only. Definite retryable rejection may retry with backoff; a provider-ambiguous result becomes `reconcile` and is never retried automatically. A worker crash while an event is `processing` also needs reconciliation. This avoids claiming exactly-once delivery without a confirmed provider idempotency contract. Outbox rows and error codes contain no recipient number, message body, or provider credentials. Staging still needs template/URL review and an approved provider contract before real delivery can be considered.
