@extends('layouts.portal')
@section('title', 'Harga & Diskon Program')
@section('content')
@if(session('success'))<div class="admin__alert admin__alert--success" role="status">{{ session('success') }}</div>@endif
@if($errors->any())<div class="admin__alert admin__alert--error" role="alert">{{ $errors->first() }}</div>@endif
@if(!$writesEnabled)<div class="admin__alert admin__alert--warning" role="status">Perubahan harga dan diskon dinonaktifkan. Pendaftar lama tetap memakai harga snapshot.</div>@endif

<div class="admin__card">
    <div class="admin__card-title">Harga dan Sesi</div>
    <p class="sub" style="margin:6px 0 16px">Perubahan berlaku untuk pendaftaran baru. Harga pendaftar lama tidak berubah.</p>
    <div class="admin__table-wrap"><table class="admin__table"><thead><tr><th>Program</th><th>Harga final</th><th>Durasi / keterangan</th><th>Min. peserta</th><th>Aksi</th></tr></thead><tbody>
    @forelse($rows as $r)
        @php($formId = 'program-' . (int) $r->id)
        <tr>
            <td><strong>{{ ucfirst($r->program) }} {{ $r->metode }}</strong></td>
            <td><input form="{{ $formId }}" class="admin__input" style="width:140px" type="number" min="0" name="harga" value="{{ (int)$r->harga }}" required @disabled(!$writesEnabled)></td>
            <td><input form="{{ $formId }}" class="admin__input" style="width:210px" type="text" name="durasi_label" value="{{ $r->durasi_label }}" placeholder="Contoh: 2 jam / sesi" @disabled(!$writesEnabled)></td>
            <td><input form="{{ $formId }}" class="admin__input" style="width:90px" type="number" min="1" name="min_peserta" value="{{ (int)$r->min_peserta }}" @disabled(!$writesEnabled)></td>
            <td>
                <form id="{{ $formId }}" method="POST" action="{{ route('portal.admin.program.update') }}">@csrf
                    <input type="hidden" name="id" value="{{ (int)$r->id }}">
                </form>
                <button form="{{ $formId }}" class="admin__btn admin__btn--primary admin__btn--sm" name="simpan_program" value="1" @disabled(!$writesEnabled)>Simpan</button>
            </td>
        </tr>
    @empty<tr><td colspan="5">Belum ada konfigurasi program.</td></tr>@endforelse
    </tbody></table></div>
</div>

<div class="admin__card"><div class="admin__card-title">Buat Diskon</div>
<form method="POST" action="{{ route('portal.admin.program.update') }}" style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end;margin-top:12px">@csrf
    <div><label class="admin__form-label" for="kode">Kode</label><input id="kode" class="admin__input" name="kode" required maxlength="40" placeholder="RAMADAN26" @disabled(!$writesEnabled)></div>
    <div style="flex:1;min-width:180px"><label class="admin__form-label" for="nama">Nama diskon</label><input id="nama" class="admin__input" name="nama" required maxlength="120" placeholder="Promo Ramadan" @disabled(!$writesEnabled)></div>
    <div><label class="admin__form-label" for="tipe">Jenis</label><select id="tipe" class="admin__input" name="tipe" @disabled(!$writesEnabled)><option value="persen">Persen</option><option value="nominal">Nominal</option></select></div>
    <div><label class="admin__form-label" for="nilai">Nilai</label><input id="nilai" class="admin__input" type="number" name="nilai" min="1" required @disabled(!$writesEnabled)></div>
    <div><label class="admin__form-label" for="program">Program</label><select id="program" class="admin__input" name="program" @disabled(!$writesEnabled)><option value="semua">Semua</option><option value="offline">Offline</option><option value="online">Online</option><option value="dauroh">Dauroh</option></select></div>
    <div><label class="admin__form-label" for="metode">Metode (opsional)</label><input id="metode" class="admin__input" name="metode" maxlength="30" placeholder="Privat" @disabled(!$writesEnabled)></div>
    <div><label class="admin__form-label" for="mulai">Mulai</label><input id="mulai" class="admin__input" type="datetime-local" name="mulai" @disabled(!$writesEnabled)></div>
    <div><label class="admin__form-label" for="berakhir">Berakhir</label><input id="berakhir" class="admin__input" type="datetime-local" name="berakhir" @disabled(!$writesEnabled)></div>
    <div><label class="admin__form-label" for="batas_penggunaan">Batas pakai</label><input id="batas_penggunaan" class="admin__input" type="number" min="1" name="batas_penggunaan" placeholder="Tanpa batas" @disabled(!$writesEnabled)></div>
    <button class="admin__btn admin__btn--primary" name="tambah_diskon" value="1" @disabled(!$writesEnabled)>Buat Diskon</button>
</form></div>

<div class="admin__card"><div class="admin__card-title">Daftar Diskon</div>
<div class="admin__table-wrap"><table class="admin__table"><thead><tr><th>Kode</th><th>Potongan</th><th>Cakupan</th><th>Masa berlaku</th><th>Pemakaian</th><th>Status</th><th></th></tr></thead><tbody>
@forelse($discounts as $d)
<tr>
    <td><strong>{{ $d->kode }}</strong><br><span class="sub">{{ $d->nama }}</span></td>
    <td>{{ $d->tipe === 'persen' ? (int)$d->nilai.'%' : 'Rp'.number_format((int)$d->nilai,0,',','.') }}</td>
    <td>{{ ucfirst($d->program) }}{{ $d->metode ? ' · '.$d->metode : '' }}</td>
    <td class="sub">{{ $d->mulai ?: 'sekarang' }} — {{ $d->berakhir ?: 'selamanya' }}</td>
    <td>{{ (int)$d->terpakai }} / {{ $d->batas_penggunaan ? (int)$d->batas_penggunaan : '∞' }}</td>
    <td><span class="admin__badge admin__badge--{{ $d->aktif ? 'green' : 'gray' }}">{{ $d->aktif ? 'Aktif' : 'Nonaktif' }}</span></td>
    <td><form method="POST" action="{{ route('portal.admin.program.update') }}">@csrf
        <button class="admin__btn admin__btn--sm" name="ubah_status_diskon" value="{{ (int)$d->id }}" @disabled(!$writesEnabled)>{{ $d->aktif ? 'Nonaktifkan' : 'Aktifkan' }}</button>
    </form></td>
</tr>
@empty<tr><td colspan="7">Belum ada diskon.</td></tr>@endforelse
</tbody></table></div></div>
@endsection
