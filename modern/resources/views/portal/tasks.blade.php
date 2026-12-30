@extends('layouts.portal')
@section('title','Tugas masuk')
@section('content')
@if($errors->any())<p role="alert">{{ $errors->first() }}</p>@endif
@forelse($tasks as $task)<section class="panel"><h2>{{ $task->judul_jurnal }}</h2><p>{{ $task->status_review }} · {{ $task->nilai ?? '—' }}</p>
<a href="{{ route('portal.journal.download',$task->id) }}">Unduh</a>
<form method="post" action="{{ route('portal.tasks.grade',$task->id) }}">@csrf
<label>Status <select name="status_review">@foreach(['pending','acc','revisi'] as $s)<option @selected($task->status_review===$s)>{{ $s }}</option>@endforeach</select></label>
<label>Nilai <select name="nilai"><option value="">—</option>@foreach(['A+','A','A-','B+','B','B-','C+','C','D','E'] as $g)<option @selected($task->nilai===$g)>{{ $g }}</option>@endforeach</select></label>
<button>Simpan</button></form></section>@empty<p>Belum ada tugas.</p>@endforelse
@if($tasks->previousPageUrl())<a href="{{ $tasks->previousPageUrl() }}">Sebelumnya</a>@endif
@if($tasks->nextPageUrl())<a href="{{ $tasks->nextPageUrl() }}">Selanjutnya</a>@endif
@endsection
