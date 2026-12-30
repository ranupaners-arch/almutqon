@extends('layouts.portal')
@section('title','Kalender Agenda')
@section('content')
<p><a href="{{ route('portal.student') }}">Kembali ke dashboard peserta</a></p>
<section class="panel">
    <h2>Agenda terdekat</h2>
    @forelse($agenda as $row)
        <article style="padding:12px 0;border-bottom:1px solid var(--line)">
            <strong>{{ \Illuminate\Support\Carbon::parse($row->tanggal)->format('d M Y') }}</strong>
            @if($row->jam_mulai)
                · {{ substr((string)$row->jam_mulai,0,5) }}{{ $row->jam_selesai ? '–'.substr((string)$row->jam_selesai,0,5) : ' WIB' }}
            @endif
            <div><strong>{{ $row->judul }}</strong> · {{ ['global'=>'Global','offline'=>'Offline','online'=>'Online','dauroh'=>'Dauroh'][$row->cakupan] ?? $row->cakupan }}</div>
            @if($row->lokasi)
                <div class="muted">{{ $row->lokasi }}</div>
            @endif
            @if($row->deskripsi)
                <div class="muted">{{ \Illuminate\Support\Str::limit($row->deskripsi,120) }}</div>
            @endif
        </article>
    @empty
        <p>Belum ada agenda mendatang.</p>
    @endforelse
</section>
@endsection
