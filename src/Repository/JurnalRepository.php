<?php
declare(strict_types=1);

namespace Almutqon\Repository;

use PDO;

// Query tabel `jurnal_peserta` (tugas yang diunggah peserta).
final class JurnalRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    // Semua tugas milik email ini, termasuk yang sudah disembunyikan peserta.
    public function jumlahMilik(string $email): int
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM jurnal_peserta WHERE user_email = ?');
        $stmt->execute([$email]);
        return (int) $stmt->fetchColumn();
    }

    /** Riwayat tugas yang belum disembunyikan peserta, beserta program dan guru tujuan, terbaru dulu. @return list<array<string,mixed>> */
    public function riwayatMilik(string $email): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT j.id, j.judul_jurnal, j.status_review, j.nilai, j.diunggah_pada, j.dinilai_oleh,
                    p.program, p.metode, p.enrollment_id, u.name AS nama_guru, u.staff_id, u.id_pengajar
             FROM jurnal_peserta j
             LEFT JOIN pendaftar p ON p.id = j.pendaftar_id
             LEFT JOIN users u ON u.id = j.pengajar_id
             WHERE j.user_email = ? AND j.hapus_user = 0
             ORDER BY j.id DESC'
        );
        $stmt->execute([$email]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Sembunyikan tugas dari riwayat peserta (pengajar dan admin tetap melihat; file dipertahankan).
    // Mengembalikan false bila tugas tidak ada, bukan milik email ini, atau sudah disembunyikan.
    public function sembunyikanUntukPeserta(int $id, string $email): bool
    {
        $stmt = $this->pdo->prepare('UPDATE jurnal_peserta SET hapus_user = 1 WHERE id = ? AND user_email = ? AND hapus_user = 0');
        $stmt->execute([$id, $email]);
        return $stmt->rowCount() > 0;
    }
}
