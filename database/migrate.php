<?php
declare(strict_types=1);

// Runner migrasi: menjalankan database/migrations/*.sql berurutan, masing-masing
// dalam satu transaksi (DDL PostgreSQL bersifat transaksional, jadi migrasi yang
// gagal tidak meninggalkan skema setengah jadi). Hasil dicatat di schema_migrations.
//   php database/migrate.php             jalankan migrasi yang belum dijalankan
//   php database/migrate.php --status    tampilkan status tanpa mengubah database
require_once dirname(__DIR__) . '/tools/cli-only.php';
require_once dirname(__DIR__) . '/config/database.php';

$migrations = glob(__DIR__ . '/migrations/*.sql') ?: [];
sort($migrations, SORT_STRING);

$dryRun = in_array('--dry-run', $argv, true);
$statusOnly = in_array('--status', $argv, true);
$migrationTableExists = (int) $pdo->query(
    "SELECT COUNT(*) FROM information_schema.tables
     WHERE table_schema = current_schema() AND table_name = 'schema_migrations'"
)->fetchColumn() === 1;
$applied = $migrationTableExists
    ? array_fill_keys($pdo->query('SELECT migration FROM schema_migrations')->fetchAll(PDO::FETCH_COLUMN), true)
    : [];
$pending = [];

foreach ($migrations as $path) {
    $name = basename($path);
    $done = isset($applied[$name]);
    echo sprintf("[%s] %s\n", $done ? 'done' : 'pending', $name);
    if (!$done) {
        $pending[] = $path;
    }
}

if ($statusOnly || $dryRun) {
    echo count($pending) . " migrasi belum dijalankan.\n";
    exit(0);
}

$pdo->exec("CREATE TABLE IF NOT EXISTS schema_migrations (
    migration VARCHAR(190) PRIMARY KEY,
    executed_at TIMESTAMP NOT NULL DEFAULT NOW()
)");

foreach ($pending as $path) {
    $name = basename($path);
    echo "Menjalankan {$name}...\n";
    $sql = file_get_contents($path);
    if ($sql === false || trim($sql) === '') {
        fwrite(STDERR, "Migrasi {$name} kosong atau tidak terbaca.\n");
        exit(1);
    }
    try {
        $pdo->beginTransaction();
        $pdo->exec($sql);
        $pdo->prepare('INSERT INTO schema_migrations (migration) VALUES (?)')->execute([$name]);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        fwrite(STDERR, "Migrasi {$name} gagal: " . $e->getMessage() . "\n");
        exit(1);
    }
}

echo "Migrasi selesai.\n";
