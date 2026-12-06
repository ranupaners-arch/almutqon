<?php
declare(strict_types=1);

namespace Almutqon\Repository;

use PDO;

// Query tabel `absensi`.
final class AbsensiRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * Status kehadiran tercatat, dikelompokkan per pendaftar.
     * @param list<int> $pendaftarIds
     * @return array<int, list<string>> pendaftar_id => daftar status ('hadir', 'izin', 'sakit', 'alpa')
     */
    public function statusPerPendaftar(array $pendaftarIds): array
    {
        $pendaftarIds = array_values(array_map('intval', $pendaftarIds));
        if ($pendaftarIds === []) {
            return [];
        }
        $ph = implode(',', array_fill(0, count($pendaftarIds), '?'));
        $stmt = $this->pdo->prepare("SELECT pendaftar_id, status FROM absensi WHERE pendaftar_id IN ($ph)");
        $stmt->execute($pendaftarIds);
        $hasil = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $hasil[(int) $row['pendaftar_id']][] = (string) $row['status'];
        }
        return $hasil;
    }
}
