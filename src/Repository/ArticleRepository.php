<?php
declare(strict_types=1);

namespace Almutqon\Repository;

use PDO;

// Query tabel `articles` untuk halaman publik (beranda, daftar, detail) dan admin artikel.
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

    /** Semua artikel untuk tabel admin, terbaru dulu. @return list<array<string,mixed>> */
    public function all(): array
    {
        return $this->pdo->query('SELECT * FROM articles ORDER BY id DESC')->fetchAll(PDO::FETCH_ASSOC);
    }

    // Judul dianggap sama tanpa membedakan huruf besar/kecil, seperti collation MySQL sebelumnya.
    public function titleExists(string $judul): bool
    {
        $stmt = $this->pdo->prepare('SELECT 1 FROM articles WHERE LOWER(judul) = LOWER(?) LIMIT 1');
        $stmt->execute([$judul]);
        return $stmt->fetchColumn() !== false;
    }

    /** Simpan artikel baru bertanggal sekarang. @return int id artikel */
    public function create(string $judul, string $author, string $kategori, string $gambar, string $konten): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO articles (judul, author, kategori, gambar, konten, tanggal) VALUES (?, ?, ?, ?, ?, NOW()) RETURNING id'
        );
        $stmt->execute([$judul, $author, $kategori, $gambar, $konten]);
        return (int) $stmt->fetchColumn();
    }

    public function delete(int $id): void
    {
        $this->pdo->prepare('DELETE FROM articles WHERE id = ?')->execute([$id]);
    }

    // ID yang akan dipakai artikel berikutnya: nilai terakhir sequence kolom identity + 1.
    public function nextId(): int
    {
        return (int) $this->pdo->query(
            "SELECT COALESCE(pg_sequence_last_value(pg_get_serial_sequence('articles', 'id')), 0) + 1"
        )->fetchColumn();
    }

    // Mulai ulang penomoran dari 1. Pemanggil wajib memastikan tabel kosong.
    public function resetIds(): void
    {
        $this->pdo->exec('ALTER TABLE articles ALTER COLUMN id RESTART WITH 1');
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
