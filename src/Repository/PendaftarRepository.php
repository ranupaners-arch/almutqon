<?php
declare(strict_types=1);

namespace Almutqon\Repository;

use PDO;

// Query tabel `pendaftar`. Saat ini dipakai halaman akun peserta.
final class PendaftarRepository
{
    // Pendaftaran milik peserta: tertaut lewat user_id, atau data lama tanpa user_id yang cocok emailnya.
    private const MILIK = '(user_id = ? OR (user_id IS NULL AND user_email = ?))';

    public function __construct(private readonly PDO $pdo)
    {
    }

    /** Pendaftaran LUNAS milik peserta, terbaru dulu. @return list<array{id:int, enrollment_id:?string, program:string, nama:string, metode:string}> */
    public function lunasMilik(int $userId, string $email): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, enrollment_id, program, nama, metode FROM pendaftar WHERE ' . self::MILIK
            . " AND status_pembayaran = 'lunas' ORDER BY id DESC"
        );
        $stmt->execute([$userId, $email]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Program (offline/online/dauroh) yang sudah LUNAS milik peserta, tanpa duplikat. @return list<string> */
    public function programLunasMilik(int $userId, string $email): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT DISTINCT program FROM pendaftar WHERE ' . self::MILIK . " AND status_pembayaran = 'lunas'"
        );
        $stmt->execute([$userId, $email]);
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    public function jumlahLunasMilik(int $userId, string $email): int
    {
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*) FROM pendaftar WHERE ' . self::MILIK . " AND status_pembayaran = 'lunas'"
        );
        $stmt->execute([$userId, $email]);
        return (int) $stmt->fetchColumn();
    }
}
