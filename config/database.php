<?php
// config/database.php
// Kredensial DB dibaca dari variabel env (file .env di root) — bukan hardcoded.
// Catatan: getenv() mengembalikan FALSE bila tidak diset; wajib cek !== false.

require_once __DIR__ . '/runtime.php';
require_once __DIR__ . '/autoload.php'; // kelas di src/ (repository) tersedia di mana pun $pdo ada
require_production_environment(['APP_URL', 'DB_HOST', 'DB_NAME', 'DB_USER', 'DB_PASS']);

$host = getenv('DB_HOST') !== false ? getenv('DB_HOST') : '127.0.0.1';
$port = getenv('DB_PORT') !== false ? (int) getenv('DB_PORT') : 5432;
$dbname = getenv('DB_NAME') !== false ? getenv('DB_NAME') : 'almutqon';
$username = getenv('DB_USER') !== false ? getenv('DB_USER') : 'root';
$password = getenv('DB_PASS') !== false ? getenv('DB_PASS') : '';

try {
    $pdo = new PDO(
        "pgsql:host=$host;port=$port;dbname=$dbname",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
    // Zona waktu sesi sama dengan aplikasi agar NOW() konsisten dengan date() PHP.
    $pdo->exec("SET TIME ZONE 'Asia/Jakarta'");
} catch (PDOException $e) {
    error_log('Database connection failed: ' . $e->getMessage());
    http_response_code(500);
    exit('Terjadi gangguan koneksi database. Silakan hubungi administrator.');
}
