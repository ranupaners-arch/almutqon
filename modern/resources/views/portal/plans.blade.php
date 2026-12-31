@extends('layouts.portal')
@section('title','RPP Materi')
@section('content')
<section class="admin__card"><h2>Tambah RPP</h2>@if($errors->any())<p role="alert">{{ $errors->first() }}</p>@endif
<form class="admin__form" method="post" action="{{ route('portal.plans.store') }}">@csrf
<p><label class="admin__form-label">Judul <input name="judul" required maxlength="255" class="admin__input"></label></p><p><label class="admin__form-label">Program <select name="program" class="admin__input">@foreach(['offline','online','dauroh'] as $p)<option>{{ $p }}</option>@endforeach</select></label></p>
<p><label class="admin__form-label">Materi <select name="materi_id" class="admin__input"><option value="">—</option>@foreach($materials as $m)<option value="{{ $m->id }}">{{ $m->program }} · {{ $m->judul }}</option>@endforeach</select></label></p>
<p><label class="admin__form-label">Tujuan <textarea name="tujuan" maxlength="5000" class="admin__input"></textarea></label></p><p><label class="admin__form-label">Kegiatan <textarea name="kegiatan" maxlength="10000" class="admin__input"></textarea></label></p>
<p><label class="admin__form-label">Durasi (menit) <input type="number" name="durasi" min="1" class="admin__input"></label> <label class="admin__form-label">Tanggal <input type="date" name="tanggal" class="admin__input"></label></p><button class="admin__btn admin__btn--primary">Simpan RPP</button></form></section>
@forelse($plans as $plan)<section class="admin__card"><h2>{{ $plan->judul }}</h2><p>{{ $plan->teacher }} · {{ $plan->program }} · {{ $plan->tanggal ?? '—' }}</p><p>{{ $plan->tujuan }}</p><p>{{ $plan->kegiatan }}</p>
@if((int)$plan->pengajar_id===(int)$account->id||$account->peran==='direktur')<form class="admin__form" method="post" action="{{ route('portal.plans.delete',$plan->id) }}">@csrf @method('DELETE')<button class="admin__btn admin__btn--primary">Hapus</button></form>@endif</section>
@empty<p>Belum ada RPP.</p>@endforelse
@if($plans->previousPageUrl())<a href="{{ $plans->previousPageUrl() }}">Sebelumnya</a>@endif @if($plans->nextPageUrl())<a href="{{ $plans->nextPageUrl() }}">Selanjutnya</a>@endif
@endsection
