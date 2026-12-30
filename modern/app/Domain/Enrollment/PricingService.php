<?php
declare(strict_types=1);

namespace App\Domain\Enrollment;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use LogicException;

final class PricingService
{
    /**
     * Calculate a server-side quote from the active catalog. Never trust client prices.
     * Lock rows only inside the registration transaction.
     */
    public function quote(string $program, string $method, int $participants, string $code = '', bool $lock = false): array
    {
        if ($lock && DB::transactionLevel() < 1) {
            throw new LogicException('Pricing locks require a transaction.');
        }
        $allowed = match ($program) {
            'offline', 'online' => ['Privat', 'Non-Privat'],
            'dauroh' => ['Offline', 'Online'],
            default => [],
        };
        if (!in_array($method, $allowed, true)) {
            throw ValidationException::withMessages(['metode' => 'Program atau metode tidak valid.']);
        }
        $query = DB::table('program_prices')->where('program', $program)
            ->where('metode', $method)->where('aktif', 1);
        $price = ($lock ? $query->lockForUpdate() : $query)->first();
        if (!$price) {
            throw ValidationException::withMessages(['metode' => 'Harga program tidak tersedia.']);
        }
        $participants = $program === 'dauroh' ? $participants : max(1, $participants);
        if ($participants < max(1, (int) $price->min_peserta) && $program === 'dauroh') {
            throw ValidationException::withMessages(['jumlah_peserta' => 'Jumlah peserta di bawah minimum program.']);
        }
        $unit = (int) $price->harga;
        $multiplier = $program === 'dauroh' ? $participants : 1;
        if ($unit < 0 || $multiplier < 1 || $unit > intdiv(2147483647, $multiplier)) {
            throw ValidationException::withMessages(['jumlah_peserta' => 'Total biaya di luar batas yang didukung.']);
        }
        $base = $unit * $multiplier;
        $code = strtoupper(trim($code));
        $discount = null;
        $amount = 0;
        if ($code !== '') {
            $query = DB::table('program_discounts')->where('kode', $code)->where('aktif', 1)
                ->where(fn ($q) => $q->whereNull('mulai')->orWhere('mulai', '<=', DB::raw('NOW()')))
                ->where(fn ($q) => $q->whereNull('berakhir')->orWhere('berakhir', '>=', DB::raw('NOW()')))
                ->where(fn ($q) => $q->whereNull('batas_penggunaan')->orWhereColumn('terpakai', '<', 'batas_penggunaan'))
                ->where(fn ($q) => $q->where('program', 'semua')->orWhere('program', $program))
                ->where(fn ($q) => $q->where('metode', '')->orWhere('metode', $method));
            $discount = ($lock ? $query->lockForUpdate() : $query)->first();
            if (!$discount) {
                throw ValidationException::withMessages(['kode_diskon' => 'Kode diskon tidak valid atau sudah tidak berlaku.']);
            }
            $value = max(0, (int) $discount->nilai);
            $amount = $discount->tipe === 'persen'
                ? intdiv($base * min(100, $value), 100)
                : min($base, $value);
        }
        return [
            'biaya_awal' => $base, 'diskon_nominal' => $amount,
            'biaya' => $base - $amount, 'diskon_id' => $discount?->id,
            'kode_diskon' => $code, 'jumlah_peserta' => $participants,
            'label' => ucfirst($program).' '.$method,
        ];
    }
}
