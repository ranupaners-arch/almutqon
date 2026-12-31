@extends('layouts.portal')
@section('title', 'Dashboard')
@section('content')
<div class="admin__card" style="display:flex;align-items:center;gap:16px">
    <span style="width:64px;height:64px;border-radius:50%;overflow:hidden;flex:none;display:inline-flex;align-items:center;justify-content:center;background:linear-gradient(135deg,#166534,#14532D);color:#fff;font-size:24px;font-weight:800">
        {{ mb_strtoupper(mb_substr((string)($account->name ?? '?'), 0, 1)) }}
    </span>
    <div>
        <div style="font-size:18px;font-weight:800">{{ $account->name ?? '—' }}</div>
        <div style="font-size:13px;color:var(--admin-muted)">Staff ID: <code>{{ $account->staff_id ?? $account->id_pengajar ?? '—' }}</code> · {{ $account->peran }}</div>
        <div style="font-size:13px;color:var(--admin-muted)">{{ $account->email }}</div>
    </div>
</div>
<div class="admin__stats">
    <div class="admin__stat"><div class="admin__stat-icon admin__stat-icon--blue"><span class="material-symbols-rounded">folder_open</span></div><div><div class="admin__stat-num">{{ $stats['Materi kursus'] ?? 0 }}</div><div class="admin__stat-label">Materi Kursus</div></div></div>
    <div class="admin__stat"><div class="admin__stat-icon admin__stat-icon--teal"><span class="material-symbols-rounded">calendar_month</span></div><div><div class="admin__stat-num">{{ $stats['Agenda mendatang'] ?? 0 }}</div><div class="admin__stat-label">Agenda Mendatang</div></div></div>
    <div class="admin__stat"><div class="admin__stat-icon admin__stat-icon--amber"><span class="material-symbols-rounded">assignment</span></div><div><div class="admin__stat-num">{{ $stats['Tugas perlu dinilai'] ?? 0 }}</div><div class="admin__stat-label">Tugas Perlu Dinilai</div></div></div>
    <div class="admin__stat"><div class="admin__stat-icon admin__stat-icon--green"><span class="material-symbols-rounded">verified</span></div><div><div class="admin__stat-num">{{ $stats['Tugas ACC'] ?? 0 }}</div><div class="admin__stat-label">Tugas ACC</div></div></div>
</div>
<div class="admin__card">
    <div class="admin__card-title">Aksi Cepat</div>
    <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:12px">
        <a class="admin__btn admin__btn--primary" href="{{ route('portal.tasks') }}">Nilai Tugas Masuk</a>
        <a class="admin__btn admin__btn--outline" href="{{ route('portal.materials') }}">Lihat Materi</a>
        <a class="admin__btn admin__btn--outline" href="{{ route('portal.agenda') }}">Lihat Agenda</a>
    </div>
</div>
<div class="admin__card">
    <div class="admin__card-title">RPP saya</div>
    @forelse($plans as $row)<p>{{ $row->judul }} · {{ $row->program }} · {{ $row->tanggal ?? '—' }}</p>
    @empty<p>Belum ada RPP pribadi.</p>@endforelse
</div>
@endsection
