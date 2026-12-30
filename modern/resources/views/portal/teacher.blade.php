@extends('layouts.portal')
@section('title','Dashboard Pengajar')
@section('content')
<nav><a href="{{ route('portal.agenda') }}">Agenda</a> · <a href="{{ route('portal.materials') }}">Materi</a> · <a href="{{ route('portal.tasks') }}">Tugas masuk</a> · <a href="{{ route('portal.plans') }}">RPP</a> · <a href="{{ route('portal.attendance') }}">Absensi</a> · <a href="{{ route('portal.attendance.report') }}">Rekap</a></nav>
<p>Staff ID: {{ $account->staff_id ?? $account->id_pengajar ?? '—' }} · {{ $account->peran }}</p>
<h2>Ringkasan lembaga</h2><div class="grid">@foreach($stats as $label=>$number)<section class="panel"><div class="stat">{{ $number }}</div>{{ $label }}</section>@endforeach</div>
<section class="panel"><h2>RPP saya</h2>@forelse($plans as $row)<p>{{ $row->judul }} · {{ $row->program }} · {{ $row->tanggal ?? '—' }}</p>@empty<p>Belum ada RPP pribadi.</p>@endforelse</section>
<p class="muted">Pengelolaan perwalian masih menggunakan aplikasi lama.</p>
@endsection
