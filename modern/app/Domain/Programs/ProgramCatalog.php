<?php

declare(strict_types=1);

namespace App\Domain\Programs;

use Illuminate\Support\Facades\DB;

final class ProgramCatalog
{
    /** @return list<array<string, int|string|null>> */
    public function activePrices(): array
    {
        return DB::table('program_prices')
            ->where('aktif', 1)
            ->orderBy('id')
            ->get(['program', 'metode', 'harga', 'harga_per_jam', 'durasi_menit', 'durasi_label', 'min_peserta'])
            ->map(static fn (object $row): array => [
                'program' => (string) $row->program,
                'metode' => (string) $row->metode,
                'harga' => (int) $row->harga,
                'harga_per_jam' => $row->harga_per_jam === null ? null : (int) $row->harga_per_jam,
                'durasi_menit' => $row->durasi_menit === null ? null : (int) $row->durasi_menit,
                'durasi_label' => (string) $row->durasi_label,
                'min_peserta' => (int) $row->min_peserta,
            ])->all();
    }
}
