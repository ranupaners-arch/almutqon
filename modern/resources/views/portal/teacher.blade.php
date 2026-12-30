@extends('layouts.portal')
@section('title','Dashboard Pengajar')
@section('content')
<p>Staff ID: {{ $account->staff_id ?? $account->id_pengajar ?? '—' }} · {{ $account->peran }}</p>
<h2>Ringkasan lembaga</h2><div class="grid">@foreach($stats as $label=>$number)<section class="panel"><div class="stat">{{ $number }}</div>{{ $label }}</section>@endforeach</div>
<section class="panel"><h2>RPP saya</h2>@forelse($plans as $row)<p>{{ $row->judul }} · {{ $row->program }} · {{ $row->tanggal ?? '—' }}</p>@empty<p>Belum ada RPP pribadi.</p>@endforelse</section>
<p class="muted">Tampilan baca-saja. Pengelolaan materi, tugas, absensi, RPP dan perwalian masih dilakukan melalui aplikasi lama.</p>
@endsection
