@extends('layouts.portal')
@section('title','Absensi peserta')
@section('content')
<section class="admin__card"><form class="admin__form" method="get" action="{{ route('portal.attendance') }}"><label class="admin__form-label">Program <select name="program" class="admin__input">@foreach(['offline','online','dauroh'] as $p)<option @selected($program===$p)>{{ $p }}</option>@endforeach</select></label> <label class="admin__form-label">Tanggal <input type="date" name="tanggal" value="{{ $date }}" required class="admin__input"></label> <button class="admin__btn admin__btn--primary">Tampilkan</button></form></section>
@if($errors->any())<p role="alert">{{ $errors->first() }}</p>@endif
<section class="admin__card"><form class="admin__form" method="post" action="{{ route('portal.attendance.store') }}">@csrf<input type="hidden" name="program" value="{{ $program }}"><input type="hidden" name="tanggal" value="{{ $date }}">
<div class="admin__table-wrap"><table class="admin__table admin__table"><thead><tr><th>Peserta</th><th>Status</th></tr></thead><tbody>
@forelse($students as $student)<tr><td>{{ $student->nama }} · {{ $student->enrollment_id }}</td><td><select name="hadir[{{ $student->id }}]" aria-label="Kehadiran {{ $student->nama }}" class="admin__input">@foreach(['hadir','izin','sakit','alpa'] as $s)<option @selected(($marks[$student->id]??'hadir')===$s)>{{ $s }}</option>@endforeach</select></td></tr>@empty<tr><td colspan="2">Belum ada peserta lunas.</td></tr>@endforelse
</tbody></table></div><button class="admin__btn admin__btn--primary" @disabled($students->isEmpty())>Simpan absensi</button></form></section>
@endsection
