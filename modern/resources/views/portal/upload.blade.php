@extends('layouts.portal')
@section('title','Unggah tugas')
@section('content')
<section class="panel">@if($errors->any())<p role="alert">{{ $errors->first() }}</p>@endif
<form method="post" enctype="multipart/form-data" action="{{ route('portal.upload.store') }}">@csrf
<p><label>Program <select name="pendaftar_id" required>@foreach($paid as $row)<option value="{{ $row->id }}">{{ $row->program }} {{ $row->metode }} · {{ $row->enrollment_id }}</option>@endforeach</select></label></p>
<p><label>Pengajar <select name="pengajar_id" required>@foreach($teachers as $row)<option value="{{ $row->id }}">{{ $row->name }} · {{ $row->staff_id }}</option>@endforeach</select></label></p>
<p><label>Judul <input name="judul_jurnal" required maxlength="255" value="{{ old('judul_jurnal') }}"></label></p>
<p><label>File (PDF/DOC/DOCX, 5 MB) <input type="file" name="file_jurnal" required accept=".pdf,.doc,.docx"></label></p>
<button @disabled($paid->isEmpty()||$teachers->isEmpty())>Kirim tugas</button></form></section>
@endsection
