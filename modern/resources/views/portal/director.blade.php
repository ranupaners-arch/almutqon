@extends('layouts.portal')
@section('title', 'Area direktur')
@section('content')
<h2>Ringkasan pendaftaran</h2>
<p>Seluruh program sejak awal pencatatan. Satu peserta bisa memiliki beberapa pendaftaran.</p>
<div class="admin__stats">
    <div class="admin__stat"><div class="admin__stat-icon admin__stat-icon--teal"><span class="material-symbols-rounded">groups</span></div><div><div class="admin__stat-num">{{ $summary->total }}</div><div class="admin__stat-label">Total pendaftaran</div></div></div>
    <div class="admin__stat"><div class="admin__stat-icon admin__stat-icon--amber"><span class="material-symbols-rounded">schedule</span></div><div><div class="admin__stat-num">{{ $summary->unpaid }}</div><div class="admin__stat-label">Belum bayar</div></div></div>
    <div class="admin__stat"><div class="admin__stat-icon admin__stat-icon--blue"><span class="material-symbols-rounded">pending_actions</span></div><div><div class="admin__stat-num">{{ $summary->pending }}</div><div class="admin__stat-label">Menunggu konfirmasi</div></div></div>
    <div class="admin__stat"><div class="admin__stat-icon admin__stat-icon--green"><span class="material-symbols-rounded">verified</span></div><div><div class="admin__stat-num">{{ $summary->paid }}</div><div class="admin__stat-label">Lunas</div></div></div>
</div>
    <a class="admin__btn admin__btn--outline" href="{{ route('portal.teacher') }}">Buka dashboard pengajar</a>
    <a class="admin__btn admin__btn--outline" href="{{ route('portal.staff-performance') }}">SDM &amp; Kinerja</a>
@endsection
