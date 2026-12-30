<?php
declare(strict_types=1);

// Front controller. Dipakai untuk:
//  - Apache: lewat RewriteRule di .htaccess (hanya untuk path yang tidak ada sebagai file)
//  - Server bawaan PHP: php -S 127.0.0.1:8000 router.php
$root = __DIR__;
$path = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);

if (PHP_SAPI === 'cli-server') {
    $blocked = '#^/(?:config|database|docs|tests|tools|storage|src|modern)(?:/|$)|^/\.|^/assets/(?:jurnal|materi)(?:/|$)|^/assets/.*\.(?:php|phtml|phar|php[0-9]*)$#i';
    if (preg_match($blocked, rawurldecode($path)) || preg_match('#\.(?:md|env|example)$#i', $path)) {
        http_response_code(404);
        exit('Not found');
    }
    $target = realpath($root . $path);
    if ($path !== '/' && $target !== false && str_starts_with($target, $root . DIRECTORY_SEPARATOR)
        && (is_file($target) || is_file($target . '/index.php'))) {
        return false; // layani file yang ada (aset statis, halaman lama, atau index.php folder)
    }
}

require_once $root . '/config/bootstrap.php';

$router = new Almutqon\Http\Router($root);
(require $root . '/config/routes.php')($router);
$__routeFile = $router->resolve($_SERVER['REQUEST_URI'] ?? '/', $_SERVER['REQUEST_METHOD'] ?? 'GET');
unset($router, $path, $root);

// Dijalankan di scope global agar halaman lama melihat $pdo dan variabel bootstrap lain.
// chdir: halaman lama memakai include relatif terhadap foldernya sendiri.
chdir(dirname($__routeFile));
require $__routeFile;
