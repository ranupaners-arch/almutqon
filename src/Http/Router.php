<?php
declare(strict_types=1);

namespace Almutqon\Http;

// Router kecil: peta URL bersih -> file PHP yang sudah ada. Hanya path yang
// terdaftar yang bisa dijalankan, jadi tidak ada risiko path traversal.
final class Router
{
    /** @var array<string, array{file:string, access:string, methods:list<string>}> */
    private array $routes = [];

    public function __construct(private readonly string $root)
    {
    }

    /** @param list<string> $methods */
    public function add(string $path, string $file, string $access = Guard::PUBLIC, array $methods = ['GET', 'POST']): self
    {
        $this->routes[self::normalize($path)] = ['file' => $file, 'access' => $access, 'methods' => $methods];
        return $this;
    }

    // Kembalikan path file yang harus dijalankan. Pemanggil wajib me-require file itu
    // di scope global (lihat router.php): halaman lama memakai variabel global seperti $pdo,
    // yang tidak terlihat bila require dilakukan di dalam method ini.
    public function resolve(string $uri, string $method): string
    {
        $path = self::normalize((string) parse_url($uri, PHP_URL_PATH));
        $route = $this->routes[$path] ?? null;

        if ($route === null) {
            $this->notFound();
        }
        if (!in_array(strtoupper($method), $route['methods'], true)) {
            http_response_code(405);
            header('Allow: ' . implode(', ', $route['methods']));
            exit('Metode tidak diizinkan.');
        }
        if (!Guard::allows($route['access'])) {
            header('Location: ' . Guard::loginUrl($route['access']));
            exit;
        }

        $file = $this->root . '/' . ltrim($route['file'], '/');
        if (!is_file($file)) {
            $this->notFound();
        }
        return $file;
    }

    private function notFound(): never
    {
        http_response_code(404);
        header('Content-Type: text/html; charset=UTF-8');
        exit('<!DOCTYPE html><html lang="id"><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Halaman tidak ditemukan</title><body style="font-family:system-ui,sans-serif;max-width:32rem;margin:15vh auto;padding:0 1rem"><h1>Halaman tidak ditemukan</h1><p><a href="/">Kembali ke beranda</a></p></body></html>');
    }

    private static function normalize(string $path): string
    {
        $path = '/' . trim($path, '/');
        return $path === '/' ? '/' : strtolower($path);
    }
}
