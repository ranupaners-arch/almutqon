<?php
declare(strict_types=1);

namespace Almutqon\Repository;

use PDO;

// Query tabel `materi_kursus`.
final class MateriRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * Materi untuk program tertentu, terbaru dulu.
     * @param list<string> $programs
     * @return list<array{id:int, program:string, judul:string, created_at:string}>
     */
    public function untukProgram(array $programs): array
    {
        $programs = array_values($programs);
        if ($programs === []) {
            return [];
        }
        $ph = implode(',', array_fill(0, count($programs), '?'));
        $stmt = $this->pdo->prepare(
            "SELECT id, program, judul, created_at FROM materi_kursus WHERE program IN ($ph) ORDER BY created_at DESC"
        );
        $stmt->execute($programs);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
