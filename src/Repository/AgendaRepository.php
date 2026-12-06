<?php
declare(strict_types=1);

namespace Almutqon\Repository;

use PDO;

// Query tabel `agenda`.
final class AgendaRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * Agenda dengan cakupan tertentu ('global', 'offline', 'online', 'dauroh'), urut tanggal dan jam.
     * @param list<string> $cakupan
     * @return list<array<string,mixed>>
     */
    public function untukCakupan(array $cakupan): array
    {
        $cakupan = array_values($cakupan);
        if ($cakupan === []) {
            return [];
        }
        $ph = implode(',', array_fill(0, count($cakupan), '?'));
        $stmt = $this->pdo->prepare(
            "SELECT id, judul, deskripsi, tanggal, jam_mulai, jam_selesai, lokasi, cakupan FROM agenda
             WHERE cakupan IN ($ph) ORDER BY tanggal ASC, jam_mulai ASC"
        );
        $stmt->execute($cakupan);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
