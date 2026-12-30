@extends('layouts.portal')
@section('title','Agenda kegiatan')
@section('content')
<p><a href="{{ route('portal.admin') }}">Kembali ke administrasi</a></p>
<p>{{ $agenda->count() }} agenda tercatat · {{ $upcoming }} mendatang</p>
@if(session('success'))<p role="status">{{ session('success') }}</p>@endif
@if($errors->any())<p role="alert">{{ $errors->first() }}</p>@endif
<section class="panel"><h2>Tambah agenda</h2>
<form method="post" action="{{ route('portal.admin.agenda') }}">@csrf
<label for="judul">Judul agenda</label><br><input id="judul" name="judul" maxlength="255" required><br>
<label for="tanggal">Tanggal</label><br><input id="tanggal" type="date" name="tanggal" required><br>
<label for="jam_mulai">Jam mulai</label><br><input id="jam_mulai" type="time" name="jam_mulai"><br>
<label for="jam_selesai">Jam selesai</label><br><input id="jam_selesai" type="time" name="jam_selesai"><br>
<label for="cakupan">Cakupan</label><br><select id="cakupan" name="cakupan" required><option value="global">Global (semua user)</option><option value="offline">Offline</option><option value="online">Online</option><option value="dauroh">Dauroh</option></select><br>
<label for="lokasi">Lokasi / Link</label><br><input id="lokasi" name="lokasi" maxlength="255"><br>
<label for="deskripsi">Keterangan</label><br><textarea id="deskripsi" name="deskripsi" maxlength="5000"></textarea><br>
<button name="tambah_agenda" value="1">Tambah agenda</button></form>
</section>
<section class="panel"><h2>Daftar agenda</h2>
@forelse($agenda as $item)
<article style="padding:12px 0;border-bottom:1px solid var(--line)">
<strong>{{ \Illuminate\Support\Carbon::parse($item->tanggal)->format('d M Y') }}</strong>
@if($item->jam_mulai) · {{ substr((string)$item->jam_mulai,0,5) }}@endif
@if($item->jam_selesai)–{{ substr((string)$item->jam_selesai,0,5) }}@endif
<div><strong>{{ $item->judul }}</strong> · {{ ['global'=>'Global','offline'=>'Offline','online'=>'Online','dauroh'=>'Dauroh'][$item->cakupan] ?? $item->cakupan }}</div>
@if($item->lokasi)<div class="muted">{{ $item->lokasi }}</div>@endif
@if($item->deskripsi)<div class="muted">{{ \Illuminate\Support\Str::limit($item->deskripsi,120) }}</div>@endif
<form method="post" action="{{ route('portal.admin.agenda') }}" onsubmit="return confirm('Hapus agenda ini?')">@csrf<input type="hidden" name="hapus_agenda" value="{{ $item->id }}"><button>Hapus</button></form>
</article>
@empty<p>Belum ada agenda. Tambahkan lewat formulir di atas.</p>@endforelse
</section>
@endsection
