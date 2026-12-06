<?php
declare(strict_types=1);

// Koneksi langsung ke database verif (PostgreSQL) untuk tool operator CLI saja.
// Aplikasi web TIDAK memakai ini; aplikasi berbicara ke verif lewat API (VerifClient).
//
// Sumber konfigurasi, berurutan:
//  1. AMQ_VERIF_DB_HOST, _PORT, _NAME, _USER, _PASS (env proses), bila AMQ_VERIF_DB_NAME diisi
//  2. .env milik repo verif di VERIF_REPO_PATH (default ../verif-almutqon), kunci DB_* milik verif
require_once __DIR__ . '/cli-only.php';

/** @return array{host:string, port:string, name:string, user:string, pass:string, sslmode:string} */
function verif_db_config(): array
{
    if ((string) getenv('AMQ_VERIF_DB_NAME') !== '') {
        return [
            'host' => (string) (getenv('AMQ_VERIF_DB_HOST') ?: '127.0.0.1'),
            'port' => (string) (getenv('AMQ_VERIF_DB_PORT') ?: '5432'),
            'name' => (string) getenv('AMQ_VERIF_DB_NAME'),
            'user' => (string) getenv('AMQ_VERIF_DB_USER'),
            'pass' => (string) getenv('AMQ_VERIF_DB_PASS'),
            'sslmode' => (string) getenv('AMQ_VERIF_DB_SSLMODE'),
        ];
    }
    $repo = (string) (getenv('VERIF_REPO_PATH') ?: dirname(__DIR__, 2) . '/verif-almutqon');
    $values = is_file($repo . '/.env') ? parse_ini_file($repo . '/.env', false, INI_SCANNER_RAW) : false;
    if (!is_array($values) || trim((string) ($values['DB_DATABASE'] ?? '')) === '') {
        throw new RuntimeException("Konfigurasi database verif tidak ditemukan. Isi AMQ_VERIF_DB_* atau VERIF_REPO_PATH (dicoba: {$repo}/.env).");
    }
    return [
        'host' => (string) ($values['DB_HOST'] ?? '127.0.0.1'),
        'port' => (string) ($values['DB_PORT'] ?? '5432'),
        'name' => (string) $values['DB_DATABASE'],
        'user' => (string) ($values['DB_USERNAME'] ?? ''),
        'pass' => (string) ($values['DB_PASSWORD'] ?? ''),
        'sslmode' => (string) ($values['DB_SSLMODE'] ?? ''),
    ];
}

function verif_db_connect(): PDO
{
    $c = verif_db_config();
    $dsn = "pgsql:host={$c['host']};port={$c['port']};dbname={$c['name']}" . ($c['sslmode'] !== '' ? ";sslmode={$c['sslmode']}" : '');
    return new PDO($dsn, $c['user'], $c['pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
}
