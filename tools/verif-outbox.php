<?php
declare(strict_types=1);

// Worker antrean verif: coba ulang pengiriman ke verif.almutqon yang gagal.
// Jalankan lewat cron, contoh tiap 5 menit:
//   */5 * * * * /usr/bin/php /path/almutqon/tools/verif-outbox.php >> /path/logs/almutqon-verif-outbox.log 2>&1
//   php tools/verif-outbox.php --status    tampilkan jumlah pekerjaan per status
require_once __DIR__ . '/cli-only.php';
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/config/verif-client.php';
require_once dirname(__DIR__) . '/config/pdf.php';
require_once dirname(__DIR__) . '/config/pembayaran.php';

use Almutqon\Integration\VerifOutbox;

if (in_array('--status', $argv, true)) {
    $rows = $pdo->query('SELECT status, kind, COUNT(*) AS n FROM verif_outbox GROUP BY status, kind ORDER BY status, kind')->fetchAll();
    foreach ($rows as $r) {
        echo "{$r['status']}\t{$r['kind']}\t{$r['n']}\n";
    }
    echo $rows === [] ? "Antrean kosong.\n" : '';
    exit(0);
}

if (!verif_config()['enabled']) {
    echo date('c') . " verifikasi tidak dikonfigurasi, antrean tidak diproses.\n";
    exit(0);
}

$s = VerifOutbox::runDue($pdo);
echo date('c') . " selesai={$s['done']} dibatalkan={$s['cancelled']} diulang={$s['retry']} gagal_permanen={$s['failed']}\n";
exit(0);
