<?php
declare(strict_types=1);

use Almutqon\Http\Guard;
use Almutqon\Http\Router;

// URL bersih -> file yang sudah ada. URL lama (/pages/...php) tetap berfungsi.
// Tambahkan rute baru di sini. Mulai dari halaman publik yang tidak memakai
// redirect relatif. Area akun/admin/pengajar menyusul setelah redirectnya dirapikan.
return static function (Router $router): void {
    $router
        ->add('/', 'index.php')
        ->add('/tentang', 'pages/tentang/index.php')
        ->add('/program/offline', 'pages/program/offline.php')
        ->add('/program/online', 'pages/program/online.php')
        ->add('/program/dauroh', 'pages/program/dauroh.php')
        ->add('/faq', 'pages/info/faq.php')
        ->add('/kebijakan-privasi', 'pages/info/kebijakan-privasi.php')
        ->add('/syarat-ketentuan', 'pages/info/syarat-ketentuan.php')
        ->add('/artikel', 'pages/artikel/index.php');
};
