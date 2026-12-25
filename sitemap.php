<?php
// sitemap.php — sitemap dinamis: halaman publik tetap + artikel dari database.
// Dilayani sebagai /sitemap.xml lewat aturan Nginx di server.
require_once __DIR__ . '/config/database.php';

$base = 'https://almutqon.id';
$paths = [
    '/',
    '/pages/program/online.php',
    '/pages/program/offline.php',
    '/pages/program/dauroh.php',
    '/pages/artikel/index.php',
    '/pages/tentang/index.php',
    '/pages/info/faq.php',
    '/pages/info/kebijakan-privasi.php',
    '/pages/info/syarat-ketentuan.php',
];

header('Content-Type: application/xml; charset=UTF-8');
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach ($paths as $path) {
    echo '  <url><loc>' . htmlspecialchars($base . $path, ENT_XML1, 'UTF-8') . '</loc></url>' . "\n";
}
try {
    $artikel = (new Almutqon\Repository\ArticleRepository($pdo))->latest(1000);
    foreach ($artikel as $row) {
        $loc = $base . '/pages/artikel/detail.php?id=' . (int) $row['id'];
        echo '  <url><loc>' . htmlspecialchars($loc, ENT_XML1, 'UTF-8') . '</loc>';
        $tanggal = strtotime((string) ($row['tanggal'] ?? ''));
        if ($tanggal !== false) {
            echo '<lastmod>' . date('Y-m-d', $tanggal) . '</lastmod>';
        }
        echo '</url>' . "\n";
    }
} catch (Throwable $e) {
    // Sitemap halaman tetap tetap terlayani bila database artikel bermasalah.
}
echo '</urlset>' . "\n";
