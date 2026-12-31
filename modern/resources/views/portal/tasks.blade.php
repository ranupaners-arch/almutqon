@extends('layouts.portal')
@section('title','Tugas masuk')
@section('content')
@if($errors->any())<p role="alert">{{ $errors->first() }}</p>@endif
@forelse($tasks as $task)<section class="admin__card"><h2>{{ $task->judul_jurnal }}</h2><p>{{ $task->status_review }} · {{ $task->nilai ?? '—' }}</p>
<a href="{{ route('portal.journal.download',$task->id) }}">Unduh</a>
<form class="admin__form" method="post" action="{{ route('portal.tasks.grade',$task->id) }}">@csrf
<label class="admin__form-label">Status <select name="status_review" class="admin__input">@foreach(['pending','acc','revisi'] as $s)<option @selected($task->status_review===$s)>{{ $s }}</option>@endforeach</select></label>
<label class="admin__form-label">Nilai <select name="nilai" class="admin__input"><option value="">—</option>@foreach(['A+','A','A-','B+','B','B-','C+','C','D','E'] as $g)<option @selected($task->nilai===$g)>{{ $g }}</option>@endforeach</select></label>
<button class="admin__btn admin__btn--primary">Simpan</button></form></section>@empty<p>Belum ada tugas.</p>@endforelse
@if($tasks->previousPageUrl())<a href="{{ $tasks->previousPageUrl() }}">Sebelumnya</a>@endif
@if($tasks->nextPageUrl())<a href="{{ $tasks->nextPageUrl() }}">Selanjutnya</a>@endif
@endsection
