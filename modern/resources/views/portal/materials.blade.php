@extends('layouts.portal')
@section('title','Materi Kursus')
@section('content')
<nav aria-label="Navigasi pengajar"><a href="{{ route('portal.teacher') }}">Dashboard</a> · <a href="{{ route('portal.materials') }}">Materi</a> · <a href="{{ route('portal.tasks') }}">Tugas masuk</a> · <a href="{{ route('portal.plans') }}">RPP</a> · <a href="{{ route('portal.attendance') }}">Absensi</a></nav>
@if(session('success'))<p role="status">{{ session('success') }}</p>@endif
@if($errors->any())<p role="alert">{{ $errors->first() }}</p>@endif
<section class="admin__card">
<h2>Kirim materi baru</h2>
<form class="admin__form" method="post" action="{{ route('portal.materials.store') }}" enctype="multipart/form-data">
@csrf
<p><label class="admin__form-label" for="judul">Judul materi</label><br><input id="judul" name="judul" value="{{ old('judul') }}" required maxlength="255" class="admin__input"></p>
<p><label class="admin__form-label" for="program">Program</label><br><select id="program" name="program" required class="admin__input">@foreach(['offline'=>'Offline','online'=>'Online','dauroh'=>'Dauroh'] as $value=>$label)<option value="{{ $value }}" @selected(old('program','offline')===$value)>{{ $label }}</option>@endforeach</select></p>
<p><label class="admin__form-label" for="file_materi">File (PDF/DOC/DOCX, maksimal 10 MB)</label><br><input id="file_materi" type="file" name="file_materi" required accept=".pdf,.doc,.docx" class="admin__input-file"></p>
<button class="admin__btn admin__btn--primary" type="submit">Kirim materi</button>
</form>
</section>
<section class="admin__card">
<h2>Materi kursus</h2>
<div class="admin__table-wrap"><table class="admin__table admin__table"><thead><tr><th>Materi</th><th>Program</th><th>Diunggah oleh</th><th>Aksi</th></tr></thead><tbody>
@forelse($materials as $material)
<tr><td>{{ $material->judul }}<br><small>{{ $material->created_at }}</small></td><td>{{ ucfirst($material->program) }}</td><td>{{ $material->diunggah_oleh ?? '—' }}</td><td><a href="{{ route('portal.material.download',$material->id) }}">Unduh</a></td></tr>
@empty<tr><td colspan="4">Belum ada materi kursus.</td></tr>@endforelse
</tbody></table></div>
@if($materials->previousPageUrl())<a href="{{ $materials->previousPageUrl() }}">Sebelumnya</a>@endif @if($materials->nextPageUrl())<a href="{{ $materials->nextPageUrl() }}">Selanjutnya</a>@endif
</section>
@endsection
