@extends('layouts.portal')
@section('title','Perwalian')
@section('content')
<p><a href="{{ route('portal.teacher') }}">Kembali ke dashboard pengajar</a></p>
@if(session('success'))<p role="status">{{ session('success') }}</p>@endif
@if($errors->any())<p role="alert">{{ $errors->first() }}</p>@endif
@if($account->peran==='direktur')
<section class="admin__card"><h2>Tunjuk wali</h2>
<form class="admin__form" method="post" action="{{ route('portal.mentoring') }}">@csrf<input type="hidden" name="tunjuk_wali" value="1">
<label class="admin__form-label" for="pengajar_id">Pengajar aktif</label><br><select id="pengajar_id" name="pengajar_id" required class="admin__input">@foreach($teachers as $teacher)<option value="{{ $teacher->id }}">{{ $teacher->name }} ({{ $teacher->staff_id ?: $teacher->id_pengajar ?: '—' }})</option>@endforeach</select><br>
<label class="admin__form-label" for="tipe">Tipe wali</label><br><select id="tipe" name="tipe" required class="admin__input"><option value="privat">Privat (per peserta)</option><option value="kelompok">Kelompok (per program)</option><option value="dauroh">Dauroh</option></select><br>
<label class="admin__form-label" for="pendaftar_id">Peserta lunas (khusus privat)</label><br><select id="pendaftar_id" name="pendaftar_id" class="admin__input"><option value="">—</option>@foreach($participants as $participant)<option value="{{ $participant->id }}">{{ $participant->nama }} ({{ $participant->enrollment_id ?: '—' }})</option>@endforeach</select><br>
<label class="admin__form-label" for="program">Program (kelompok/dauroh)</label><br><select id="program" name="program" class="admin__input"><option value="offline">Offline</option><option value="online">Online</option><option value="dauroh">Dauroh</option></select><br>
<button class="admin__btn admin__btn--primary">Tunjuk wali</button></form></section>
@endif
<section class="admin__card"><h2>Daftar perwalian</h2>
@forelse($assignments as $row)
<article style="padding:12px 0;border-bottom:1px solid var(--line)">
<strong>{{ $row->teacher ?? '—' }}</strong> · {{ $row->staff_id ?: $row->id_pengajar ?: '' }}
<div>{{ ['privat'=>'Wali Privat','kelompok'=>'Wali Kelompok','dauroh'=>'Wali Dauroh'][$row->tipe] ?? $row->tipe }} ·
{{ $row->tipe==='privat' ? (($row->participant ?? '—').' ('.($row->enrollment_id ?: '—').')') : ucfirst((string)$row->program) }}</div>
@if($account->peran==='direktur')
<form class="admin__form" method="post" action="{{ route('portal.mentoring') }}" onsubmit="return confirm('Cabut penunjukan ini?')">@csrf<input type="hidden" name="cabut_wali" value="{{ $row->id }}"><button class="admin__btn admin__btn--primary">Cabut wali</button></form>
@endif
</article>
@empty<p>Belum ada penunjukan wali.</p>@endforelse
</section>
@endsection
