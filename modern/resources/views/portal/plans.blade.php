@extends('layouts.portal')
@section('title','RPP Materi')
@section('content')
<section class="panel"><h2>Tambah RPP</h2>@if($errors->any())<p role="alert">{{ $errors->first() }}</p>@endif
<form method="post" action="{{ route('portal.plans.store') }}">@csrf
<p><label>Judul <input name="judul" required maxlength="255"></label></p><p><label>Program <select name="program">@foreach(['offline','online','dauroh'] as $p)<option>{{ $p }}</option>@endforeach</select></label></p>
<p><label>Materi <select name="materi_id"><option value="">—</option>@foreach($materials as $m)<option value="{{ $m->id }}">{{ $m->program }} · {{ $m->judul }}</option>@endforeach</select></label></p>
<p><label>Tujuan <textarea name="tujuan" maxlength="5000"></textarea></label></p><p><label>Kegiatan <textarea name="kegiatan" maxlength="10000"></textarea></label></p>
<p><label>Durasi (menit) <input type="number" name="durasi" min="1"></label> <label>Tanggal <input type="date" name="tanggal"></label></p><button>Simpan RPP</button></form></section>
@forelse($plans as $plan)<section class="panel"><h2>{{ $plan->judul }}</h2><p>{{ $plan->teacher }} · {{ $plan->program }} · {{ $plan->tanggal ?? '—' }}</p><p>{{ $plan->tujuan }}</p><p>{{ $plan->kegiatan }}</p>
@if((int)$plan->pengajar_id===(int)$account->id||$account->peran==='direktur')<form method="post" action="{{ route('portal.plans.delete',$plan->id) }}">@csrf @method('DELETE')<button>Hapus</button></form>@endif</section>
@empty<p>Belum ada RPP.</p>@endforelse
@if($plans->previousPageUrl())<a href="{{ $plans->previousPageUrl() }}">Sebelumnya</a>@endif @if($plans->nextPageUrl())<a href="{{ $plans->nextPageUrl() }}">Selanjutnya</a>@endif
@endsection
