<?php
declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class AdminProgramController
{
    public function index()
    {
        $rows = DB::table('program_prices')
            ->orderByRaw("CASE program WHEN 'offline' THEN 1 WHEN 'online' THEN 2 WHEN 'dauroh' THEN 3 ELSE 4 END")
            ->orderBy('id')->get();
        $discounts = DB::table('program_discounts')->orderByDesc('created_at')->get();
        $writesEnabled = (bool) config('portal.finance_pilot')
            && (bool) config('admin_program.writes_enabled');

        return view('portal.admin-program', compact('rows', 'discounts', 'writesEnabled'));
    }

    public function store(Request $request)
    {
        abort_unless(
            (bool) config('portal.finance_pilot') && (bool) config('admin_program.writes_enabled'),
            404
        );

        if ($request->has('simpan_program')) {
            $data = $request->validate([
                'id' => ['required', 'integer', 'min:1', 'max:2147483647', 'exists:program_prices,id'],
                'harga' => ['required', 'integer', 'min:0', 'max:2147483647'],
                'durasi_label' => ['nullable', 'string', 'max:120'],
                'min_peserta' => ['nullable', 'integer', 'max:2147483647'],
            ]);
            DB::table('program_prices')->where('id', $data['id'])->update([
                'harga' => (int) $data['harga'],
                'durasi_label' => trim((string) ($data['durasi_label'] ?? '')),
                'min_peserta' => max(1, (int) ($data['min_peserta'] ?? 1)),
            ]);
            return redirect()->route('portal.admin.program')->with(
                'success', 'Konfigurasi program diperbarui. Pendaftar lama tetap memakai harga snapshot.'
            );
        }

        if ($request->has('tambah_diskon')) {
            $request->merge(['kode' => strtoupper(trim((string) $request->input('kode', '')))]);
            $data = $request->validate([
                'kode' => ['required', 'string', 'regex:/^[A-Z0-9_-]{3,40}$/', 'unique:program_discounts,kode'],
                'nama' => ['required', 'string', 'max:120'],
                'tipe' => ['required', 'in:persen,nominal'],
                'nilai' => ['required', 'integer', 'min:1', 'max:2147483647'],
                'program' => ['required', 'in:semua,offline,online,dauroh'],
                'metode' => ['nullable', 'string', 'max:30'],
                'mulai' => ['nullable', 'date_format:Y-m-d\TH:i'],
                'berakhir' => ['nullable', 'date_format:Y-m-d\TH:i'],
                'batas_penggunaan' => ['nullable', 'integer', 'max:2147483647'],
            ]);
            if ($data['tipe'] === 'persen' && (int) $data['nilai'] > 100) {
                return back()->withErrors(['nilai' => 'Persentase diskon maksimal 100.'])->withInput();
            }
            if (!empty($data['mulai']) && !empty($data['berakhir'])
                && $data['berakhir'] < $data['mulai']) {
                return back()->withErrors(['berakhir' => 'Tanggal berakhir tidak boleh sebelum tanggal mulai.'])->withInput();
            }
            DB::table('program_discounts')->insert([
                'kode' => $data['kode'],
                'nama' => trim($data['nama']),
                'tipe' => $data['tipe'],
                'nilai' => (int) $data['nilai'],
                'program' => $data['program'],
                'metode' => trim((string) ($data['metode'] ?? '')),
                'mulai' => empty($data['mulai']) ? null : str_replace('T', ' ', $data['mulai']) . ':00',
                'berakhir' => empty($data['berakhir']) ? null : str_replace('T', ' ', $data['berakhir']) . ':00',
                'batas_penggunaan' => ($data['batas_penggunaan'] ?? null) === null
                    ? null : max(1, (int) $data['batas_penggunaan']),
            ]);
            return redirect()->route('portal.admin.program')->with('success', 'Diskon berhasil dibuat.');
        }

        if ($request->has('ubah_status_diskon')) {
            $data = $request->validate([
                'ubah_status_diskon' => ['required', 'integer', 'min:1', 'exists:program_discounts,id'],
            ]);
            DB::table('program_discounts')->where('id', $data['ubah_status_diskon'])
                ->update(['aktif' => DB::raw('1 - aktif')]);
            return redirect()->route('portal.admin.program')->with('success', 'Status diskon diperbarui.');
        }

        abort(400);
    }
}
