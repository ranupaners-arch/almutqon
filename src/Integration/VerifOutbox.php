<?php
declare(strict_types=1);

namespace Almutqon\Integration;

use PDO;
use StrukPdf;
use Throwable;

// Antrean percobaan ulang untuk pengiriman ke verif.almutqon yang gagal.
// enqueue() dipanggil oleh fungsi verif_* saat API gagal; runDue() dipanggil oleh cron.
// Setiap pekerjaan membaca keadaan terkini sebelum dijalankan, sehingga urutan kejadian
// (mis. lunas lalu dibatalkan) tidak menghasilkan data yang salah.
final class VerifOutbox
{
    public const MAX_ATTEMPTS = 10;
    private const BATCH = 20;
    private const CLAIM_MINUTES = 10;

    // Tidak pernah melempar: kegagalan mencatat antrean tidak boleh menggagalkan aksi admin.
    public static function enqueue(PDO $pdo, string $kind, int $refId, array $payload = []): void
    {
        if ($refId <= 0) {
            return;
        }
        try {
            $pdo->prepare(
                "INSERT INTO verif_outbox (kind, ref_id, payload) VALUES (?, ?, CAST(? AS JSONB))
                 ON CONFLICT (kind, ref_id) WHERE status = 'pending'
                 DO UPDATE SET payload = EXCLUDED.payload"
            )->execute([$kind, $refId, json_encode($payload, JSON_UNESCAPED_UNICODE)]);
        } catch (Throwable $t) {
            error_log('[verif-outbox] gagal mencatat ' . $kind . ' #' . $refId . ': ' . $t->getMessage());
        }
    }

    /** @return array{done:int, cancelled:int, retry:int, failed:int} */
    public static function runDue(PDO $pdo): array
    {
        // Klaim pekerjaan jatuh tempo dengan menggeser jadwalnya, agar dua cron yang
        // berjalan bersamaan tidak memproses pekerjaan yang sama.
        $jobs = $pdo->query(
            "UPDATE verif_outbox SET next_attempt_at = NOW() + INTERVAL '" . self::CLAIM_MINUTES . " minutes'
             WHERE id IN (
                 SELECT id FROM verif_outbox
                 WHERE status = 'pending' AND next_attempt_at <= NOW()
                 ORDER BY id LIMIT " . self::BATCH . "
                 FOR UPDATE SKIP LOCKED
             )
             RETURNING id, kind, ref_id, payload, attempts"
        )->fetchAll(PDO::FETCH_ASSOC);

        $summary = ['done' => 0, 'cancelled' => 0, 'retry' => 0, 'failed' => 0];
        foreach ($jobs as $job) {
            try {
                [$outcome, $error] = self::process($pdo, $job);
            } catch (Throwable $t) {
                [$outcome, $error] = ['retry', $t->getMessage()];
            }
            $summary[self::finish($pdo, $job, $outcome, $error)]++;
        }
        return $summary;
    }

    /** @return array{0:string, 1:string} [done|cancelled|retry, error] */
    private static function process(PDO $pdo, array $job): array
    {
        $refId = (int) $job['ref_id'];
        $payload = json_decode((string) $job['payload'], true) ?: [];

        if ($job['kind'] === 'doc_register') {
            $row = self::pendaftar($pdo, $refId);
            if (!$row || $row['status_pembayaran'] !== 'lunas' || ($row['no_invoice'] ?? '') === '') {
                return ['cancelled', ''];
            }
            if (!empty($row['verif_token']) && ($row['verif_status'] ?? '') === 'synced') {
                return ['done', ''];
            }
            $admin = 'Admin Almutqon';
            $pdf = (new StrukPdf())->struk($row, pembayaran_info(), $admin);
            $res = verif_register_doc($pdo, $refId, $row, $admin, $pdf);
            return $res['ok'] ? ['done', ''] : ['retry', $res['error']];
        }

        if ($job['kind'] === 'doc_revoke') {
            $row = self::pendaftar($pdo, $refId);
            // Tidak ada yang dicabut bila dokumen belum pernah terdaftar (tanpa verif_token).
            if (!$row || $row['status_pembayaran'] === 'lunas' || empty($row['verif_token'])) {
                return ['cancelled', ''];
            }
            $res = verif_revoke_doc($pdo, $refId);
            return $res['ok'] ? ['done', ''] : ['retry', $res['error']];
        }

        if ($job['kind'] === 'staff_sync') {
            $mode = (string) ($payload['mode'] ?? '');
            if ($mode === 'lepas') {
                $user = is_array($payload['user'] ?? null) ? $payload['user'] : [];
            } else {
                $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? AND peran <> 'user' LIMIT 1");
                $stmt->execute([$refId]);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);
                if (!$user) {
                    return ['cancelled', ''];
                }
            }
            // upsert membawa status aktif terkini dan idempoten, sehingga toggle yang tertunda
            // (termasuk untuk staff yang belum ada di verif) cukup diselesaikan dengan upsert.
            $res = verif_sync_pengajar($pdo, $user, $mode === 'lepas' ? 'lepas' : 'upsert');
            if ($res['ok']) {
                return ['done', ''];
            }
            return $res['skipped'] ? ['cancelled', $res['error']] : ['retry', $res['error']];
        }

        return ['cancelled', 'jenis tidak dikenal'];
    }

    private static function finish(PDO $pdo, array $job, string $outcome, string $error): string
    {
        $error = mb_substr($error, 0, 500);
        if ($outcome === 'done' || $outcome === 'cancelled') {
            $pdo->prepare('UPDATE verif_outbox SET status = ?, last_error = ? WHERE id = ?')
                ->execute([$outcome, $error !== '' ? $error : null, (int) $job['id']]);
            return $outcome;
        }
        $attempts = (int) $job['attempts'] + 1;
        if ($attempts >= self::MAX_ATTEMPTS) {
            $pdo->prepare("UPDATE verif_outbox SET status = 'failed', attempts = ?, last_error = ? WHERE id = ?")
                ->execute([$attempts, $error, (int) $job['id']]);
            error_log('[verif-outbox] berhenti setelah ' . $attempts . ' percobaan: ' . $job['kind'] . ' #' . $job['ref_id'] . ': ' . $error);
            return 'failed';
        }
        // Jeda bertambah: 2, 4, 8, ... menit, maksimal 6 jam.
        $minutes = min(2 ** $attempts, 360);
        $pdo->prepare("UPDATE verif_outbox SET attempts = ?, last_error = ?, next_attempt_at = NOW() + make_interval(mins => ?) WHERE id = ?")
            ->execute([$attempts, $error, $minutes, (int) $job['id']]);
        return 'retry';
    }

    private static function pendaftar(PDO $pdo, int $id): array|false
    {
        $stmt = $pdo->prepare('SELECT * FROM pendaftar WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
