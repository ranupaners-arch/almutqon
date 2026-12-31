@extends('account-portal')
@section('account-active', 'unggah')
@section('title', 'Unggah Tugas')
@section('content')
@if(session('success'))<div class="admin__alert admin__alert--success" role="status">{{ session('success') }}</div>@endif
@if($errors->any())<div class="admin__alert admin__alert--error" role="alert">{{ $errors->first() }}</div>@endif
@if($paid->isEmpty())
<div class="admin__card" style="text-align:center; padding:48px 24px;">
        <span class="material-symbols-rounded" style="font-size:40px; color:#CBD5E1;">lock</span>
        <p style="font-size:16px; font-weight:800; margin:12px 0 6px;">Halaman khusus peserta aktif</p>
        <p style="font-size:14px; color:var(--admin-muted); margin:0 0 20px;">Selesaikan pembayaran program Anda terlebih dahulu untuk mengunggah tugas.</p>
        <a class="admin__btn admin__btn--primary" href="{{ config('portal.finance_pilot') ? route('portal.enrollments') : route('portal.student') . '#pendaftaran' }}">Lihat Pendaftaran Saya</a>
    </div>
@else
@php
$labelProgram = static fn ($row) => match ((string) $row->program) {
    'offline' => 'Offline ' . ($row->metode ?: ''),
    'online' => 'Online ' . ($row->metode ?: ''),
    'dauroh' => 'Dauroh ' . ($row->metode ?: ''),
    default => ucfirst((string) $row->program),
};
@endphp
<div class="admin__stats">
    <div class="admin__stat">
        <div class="admin__stat-icon admin__stat-icon--teal"><span class="material-symbols-rounded">school</span></div>
        <div><div class="admin__stat-num">{{ $paid->count() }}</div><div class="admin__stat-label">Program Aktif</div></div>
    </div>
    <div class="admin__stat">
        <div class="admin__stat-icon admin__stat-icon--amber"><span class="material-symbols-rounded">upload_file</span></div>
        <div><div class="admin__stat-num">{{ $totalTugas }}</div><div class="admin__stat-label">Tugas Diunggah</div></div>
    </div>
</div>
<div class="admin__card">
    <div class="admin__card-title">Unggah Tugas</div>
    <p style="font-size:13px;color:var(--admin-muted);margin:4px 0 0">Format PDF / DOC / DOCX, maksimal 5MB.</p>
    <form method="POST" action="{{ route('portal.upload.store') }}" enctype="multipart/form-data" style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end;margin-top:12px">
        @csrf
        <div class="admin__form-group" style="flex:1;min-width:180px">
            <label class="admin__form-label" for="jurnal_program">Program</label>
            <select id="jurnal_program" name="pendaftar_id" class="admin__input" required>
                @foreach($paid as $row)<option value="{{ $row->id }}">{{ $labelProgram($row) }} ({{ $row->enrollment_id ?: '-' }})</option>@endforeach
            </select>
        </div>
        <div class="admin__form-group" style="flex:2;min-width:200px">
            <label class="admin__form-label" for="jurnal_judul">Jenis Tugas</label>
            <input type="text" id="jurnal_judul" name="judul_jurnal" class="admin__input" required maxlength="255" placeholder="Contoh: Jurnal Ilmiah, Tugas Akhir, …" value="{{ old('judul_jurnal') }}">
        </div>
        <div class="admin__form-group" style="flex:2;min-width:220px">
            <label class="admin__form-label" for="jurnal_guru">Kirim ke Pengajar</label>
            @if($teachers->isEmpty())
                <input id="jurnal_guru" type="text" class="admin__input" disabled value="Belum ada pengajar aktif">
            @else
                <select id="jurnal_guru" name="pengajar_id" class="admin__input" required>
                    @foreach($teachers as $teacher)
                        <option value="{{ $teacher->id }}">{{ $teacher->name }} (Staff ID: {{ $teacher->staff_id ?: ($teacher->id_pengajar ?? '-') }})</option>
                    @endforeach
                </select>
            @endif
        </div>
        <div class="admin__form-group" style="flex:2;min-width:200px">
            <label class="admin__form-label" for="jurnal_file">File Tugas</label>
            <input type="file" id="jurnal_file" name="file_jurnal" class="admin__input-file" required accept=".pdf,.doc,.docx">
        </div>
        <button type="submit" class="admin__btn admin__btn--primary" @disabled($teachers->isEmpty())>Unggah Tugas</button>
    </form>
</div>
@endif
@endsection
