<?php
declare(strict_types=1);

// Backup database almutqon dan verif dengan pg_dump (format custom, pulihkan dengan pg_restore).
//   php tools/backup-databases.php --output-dir=/path --stamp=YYYYMMDD-HHMMSS
// Password dikirim lewat env PGPASSWORD proses pg_dump, tidak muncul di daftar proses.
// Konfigurasi verif: lihat tools/verif-db.php.
require_once __DIR__ . '/cli-only.php';

$options = getopt('', ['output-dir:', 'stamp:']);
$outputDir = (string) ($options['output-dir'] ?? '');
$stamp = (string) ($options['stamp'] ?? date('Ymd-His'));
if ($outputDir === '' || !is_dir($outputDir) || !preg_match('/^[0-9]{8}-[0-9]{6}$/', $stamp)) {
    fwrite(STDERR, "Gunakan --output-dir=/path --stamp=YYYYMMDD-HHMMSS\n");
    exit(2);
}

require_once dirname(__DIR__) . '/config/database.php';
require_once __DIR__ . '/verif-db.php';

/** @param array{host:string, port:string, name:string, user:string, pass:string} $c */
function backup_pg_dump(array $c, string $path): void
{
    if (file_exists($path)) {
        throw new RuntimeException("{$path} sudah ada.");
    }
    $command = ['pg_dump', '--format=custom', '--no-owner', '--no-privileges',
        '--host=' . $c['host'], '--port=' . $c['port'], '--username=' . $c['user'], '--dbname=' . $c['name'], '--file=' . $path];
    $env = getenv() + ['PGPASSWORD' => $c['pass']];
    $env['PGPASSWORD'] = $c['pass'];
    $process = proc_open($command, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, null, $env);
    if (!is_resource($process)) {
        throw new RuntimeException('pg_dump tidak dapat dijalankan. Pastikan pg_dump terpasang.');
    }
    stream_get_contents($pipes[1]);
    $stderr = (string) stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    if (proc_close($process) !== 0) {
        @unlink($path);
        throw new RuntimeException('pg_dump gagal untuk ' . $c['name'] . ': ' . trim($stderr));
    }
}

/** @return array<string,int> jumlah baris per tabel, untuk ringkasan */
function backup_row_counts(PDO $connection): array
{
    $tables = $connection->query(
        "SELECT table_name FROM information_schema.tables
         WHERE table_schema = current_schema() AND table_type = 'BASE TABLE' ORDER BY table_name"
    )->fetchAll(PDO::FETCH_COLUMN);
    $counts = [];
    foreach ($tables as $table) {
        if (!preg_match('/^[A-Za-z0-9_]+$/', (string) $table)) {
            throw new RuntimeException('Nama tabel tidak aman.');
        }
        $counts[(string) $table] = (int) $connection->query('SELECT COUNT(*) FROM "' . $table . '"')->fetchColumn();
    }
    return $counts;
}

$website = ['host' => (string) $host, 'port' => (string) $port, 'name' => (string) $dbname, 'user' => (string) $username, 'pass' => (string) $password];
$websitePath = rtrim($outputDir, '/') . "/almutqon-before-reset-{$stamp}.dump";
$verifPath = rtrim($outputDir, '/') . "/verif-almutqon-before-reset-{$stamp}.dump";

backup_pg_dump($website, $websitePath);
backup_pg_dump(verif_db_config(), $verifPath);

$summary = [
    'website' => ['path' => $websitePath, 'bytes' => filesize($websitePath), 'tables' => backup_row_counts($pdo)],
    'verif' => ['path' => $verifPath, 'bytes' => filesize($verifPath), 'tables' => backup_row_counts(verif_db_connect())],
];
echo json_encode($summary, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL;
