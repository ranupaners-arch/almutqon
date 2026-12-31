@extends('layouts.portal')
@section('title', 'Agenda mendatang')
@section('content')
<a href="{{ route('portal.teacher') }}">Kembali ke dashboard pengajar</a>
<p>Hingga 50 kegiatan terdekat dari seluruh program.</p>
@forelse ($agenda as $item)
    <article class="admin__card">
        <p>{{ ucfirst($item->cakupan) }} · <time>{{ $item->tanggal }}</time>
            {{ substr($item->jam_mulai ?? '', 0, 5) }}
            @if ($item->jam_selesai) – {{ substr($item->jam_selesai, 0, 5) }} @endif
        </p>
        <h2>{{ $item->judul }}</h2>
        @if ($item->lokasi)<p>{{ $item->lokasi }}</p>@endif
        @if ($item->deskripsi)<p>{{ mb_strimwidth($item->deskripsi, 0, 120, '…') }}</p>@endif
    </article>
@empty
    <p>Belum ada agenda mendatang.</p>
@endforelse
@endsection
