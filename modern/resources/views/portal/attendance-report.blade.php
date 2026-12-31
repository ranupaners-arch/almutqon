@extends('layouts.portal')
@section('title','Rekap Absensi')
@section('content')
<nav aria-label="Navigasi pengajar"><a href="{{ route('portal.attendance') }}">Absensi harian</a> · <a href="{{ route('portal.attendance.report') }}">Rekap</a></nav>
@if(session('success'))<p role="status">{{ session('success') }}</p>@endif
@if($errors->any())<p role="alert">{{ $errors->first() }}</p>@endif
<section class="admin__card"><h2>Filter rekap</h2><form class="admin__form" method="get" action="{{ route('portal.attendance.report') }}">
<label class="admin__form-label">Program <select name="program" class="admin__input">@foreach(['offline','online','dauroh'] as $p)<option value="{{ $p }}" @selected($program===$p)>{{ ucfirst($p) }}</option>@endforeach</select></label>
<label class="admin__form-label">Dari <input type="date" name="dari" value="{{ $from }}" required class="admin__input"></label>
<label class="admin__form-label">Sampai <input type="date" name="sampai" value="{{ $through }}" required class="admin__input"></label><button class="admin__btn admin__btn--primary">Tampilkan</button>
</form></section>
<section class="admin__card"><h2>Hari yang disepakati · {{ ucfirst($program) }}</h2>
<p>Jadwal program saat ini: {{ $programDays ?: '—' }}</p>
<form class="admin__form" method="post" action="{{ route('portal.attendance.schedule') }}">@csrf
<input type="hidden" name="program" value="{{ $program }}"><input type="hidden" name="scope" value="program">
<input type="hidden" name="dari" value="{{ $from }}"><input type="hidden" name="sampai" value="{{ $through }}">
@foreach(['Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu'] as $day)<label class="admin__form-label" style="display:inline-block;margin:6px"><input type="checkbox" name="hari[]" value="{{ $day }}" @checked(in_array($day,explode(',',$programDays),true))>{{ $day }}</label>@endforeach
<button class="admin__btn admin__btn--primary">Simpan hari program</button></form></section>
<section class="admin__card"><h2>Rekap peserta lunas · {{ $from }} – {{ $through }}</h2>
@if($report->isEmpty())<p>Belum ada peserta lunas pada program ini.</p>@else
<div class="admin__table-wrap"><table class="admin__table admin__table"><thead><tr><th>Peserta</th><th>Jadwal sepakat</th><th>Sesi</th><th>Hadir</th><th>Izin/Sakit/Alpa</th><th>Persentase</th></tr></thead><tbody>
@foreach($report as $row)<tr><td>{{ $row->name }}<br><small>{{ $row->enrollment_id ?: '—' }}</small></td><td>{{ $row->days ?: '—' }}
<form class="admin__form" method="post" action="{{ route('portal.attendance.schedule') }}">@csrf
<input type="hidden" name="program" value="{{ $program }}"><input type="hidden" name="scope" value="{{ $row->id }}">
<input type="hidden" name="dari" value="{{ $from }}"><input type="hidden" name="sampai" value="{{ $through }}">
@foreach(['Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu'] as $day)<label class="admin__form-label"><input type="checkbox" name="hari[]" value="{{ $day }}" @checked(in_array($day,explode(',',$row->days),true))>{{ substr($day,0,3) }}</label> @endforeach
<button class="admin__btn admin__btn--primary">Simpan jadwal peserta</button></form></td><td>{{ $row->total }}</td><td>{{ $row->present }}</td><td>{{ $row->izin }}/{{ $row->sakit }}/{{ $row->alpa }}</td>
<td>@if($row->percent!==null){{ $row->percent }}%@if($row->outside>0)<br><small>{{ $row->outside }} di luar jadwal</small>@endif @else — @endif</td></tr>@endforeach
</tbody></table></div>@endif</section>
@endsection
