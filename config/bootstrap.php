<?php
declare(strict_types=1);

// Bootstrap tunggal untuk halaman baru. Urutan: runtime (env, sesi) -> autoload -> auth -> csrf -> database.
// File lama tetap boleh memanggil config/*.php sendiri; semuanya memakai require_once.
require_once __DIR__ . '/runtime.php';
require_once __DIR__ . '/autoload.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/database.php';
