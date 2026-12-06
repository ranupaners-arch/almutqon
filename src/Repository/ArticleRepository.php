<?php
declare(strict_types=1);

namespace Almutqon\Repository;

use PDO;

// Query tabel `articles` untuk halaman publik (beranda, daftar, dan detail artikel).
// Halaman admin artikel belum memakai kelas ini.
final class ArticleRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /** Artikel terbaru untuk beranda. @return list<array<string,mixed>> */
    public function latest(int $limit): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM articles ORDER BY tanggal DESC, id DESC LIMIT ?');
        $stmt->bindValue(1, max(0, $limit), PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** @return array<string,mixed>|null */
    public function find(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }
        $stmt = $this->pdo->prepare('SELECT * FROM articles WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row === false ? null : $row;
    }

    /** Kategori non-kosong beserta jumlah artikelnya, urut nama. @return list<array{kategori:string, c:int}> */
    public function categories(): array
    {
        return $this->pdo->query(
            "SELECT kategori, COUNT(*) AS c FROM articles
             WHERE kategori <> '' AND kategori IS NOT NULL
             GROUP BY kategori ORDER BY kategori"
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Jumlah artikel; null = semua kategori. */
    public function count(?string $kategori = null): int
    {
        if ($kategori === null) {
            return (int) $this->pdo->query('SELECT COUNT(*) FROM articles')->fetchColumn();
        }
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM articles WHERE kategori = ?');
        $stmt->execute([$kategori]);
        return (int) $stmt->fetchColumn();
    }

    /** Satu halaman daftar artikel, terbaru dulu; null = semua kategori. @return list<array<string,mixed>> */
    public function page(?string $kategori, int $limit, int $offset): array
    {
        $sql = 'SELECT * FROM articles' . ($kategori !== null ? ' WHERE kategori = :kategori' : '')
            . ' ORDER BY id DESC LIMIT :limit OFFSET :offset';
        $stmt = $this->pdo->prepare($sql);
        if ($kategori !== null) {
            $stmt->bindValue(':kategori', $kategori);
        }
        $stmt->bindValue(':limit', max(0, $limit), PDO::PARAM_INT);
        $stmt->bindValue(':offset', max(0, $offset), PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
