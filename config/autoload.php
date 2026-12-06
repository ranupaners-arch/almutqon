<?php
declare(strict_types=1);

// Autoload PSR-4 sederhana (tanpa Composer): namespace Almutqon\ => src/
spl_autoload_register(static function (string $class): void {
    $prefix = 'Almutqon\\';
    if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
        return;
    }
    $relative = str_replace('\\', '/', substr($class, strlen($prefix)));
    $file = dirname(__DIR__) . '/src/' . $relative . '.php';
    if (is_file($file)) {
        require $file;
    }
});
