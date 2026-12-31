@extends('layouts.portal')
@section('title','Dashboard Peserta')
@section('content')
<p><a href="{{ route('portal.upload') }}">Unggah tugas</a> · <a href="{{ route('portal.student.calendar') }}">Kalender agenda</a> · @if(config('portal.finance_pilot'))<a href="{{ route('portal.enrollments') }}">Pendaftaran & status bayar</a>@endif @if(config('portal.finance_pilot')) · <a href="{{ route('portal.enroll') }}">Daftar program</a>@endif</p>
<div class="grid"><section class="panel"><div class="stat">{{ $paid->count() }}</div>Program aktif</section><section class="panel"><div class="stat">{{ $materials->count() }}</div>Materi ditampilkan</section><section class="panel"><div class="stat">{{ $tasks->count() }}</div>Tugas ditampilkan</section></div>
<section class="panel"><h2>Pendaftaran & kehadiran</h2><div class="table"><table><thead><tr><th>Program</th><th>Enrollment ID</th><th>Pembayaran</th><th>Kehadiran</th></tr></thead><tbody>
@forelse($enrollments as $row)<tr><td>{{ $row->program }} {{ $row->metode }}</td><td>{{ $row->enrollment_id ?? '—' }}</td><td>{{ $row->status_pembayaran }} · Rp{{ number_format($row->biaya,0,',','.') }} @if($row->status_pembayaran==='lunas'&&$row->no_invoice!=='')<a href="{{ route('portal.receipt',$row->id) }}">Struk</a>@endif</td><td>@if($attendance->has($row->id)){{ round(100*$attendance[$row->id]->hadir/$attendance[$row->id]->total) }}% @else — @endif</td></tr>@empty<tr><td colspan="4">Belum ada pendaftaran.</td></tr>@endforelse
</tbody></table></div></section>
<section class="panel"><h2>Materi kursus</h2>@forelse($materials as $row)<p>{{ $row->judul }} <small>{{ $row->program }}</small> · <a href="{{ route('portal.material.download',$row->id) }}">Unduh</a></p>@empty<p>Belum ada materi dari program lunas.</p>@endforelse</section>
<section class="panel"><h2>Agenda terdekat</h2>@forelse($agenda as $row)<p>{{ $row->tanggal }} · {{ $row->judul }}</p>@empty<p>Belum ada agenda.</p>@endforelse</section>
<section class="panel"><h2>Riwayat tugas</h2>@forelse($tasks as $row)<p>{{ $row->judul_jurnal }} · {{ $row->status_review }} · {{ $row->nilai ?? '—' }} · <a href="{{ route('portal.journal.download',$row->id) }}">Unduh</a></p><form method="post" action="{{ route('portal.tasks.hide',$row->id) }}">@csrf<button>Sembunyikan</button></form>@empty<p>Belum ada tugas.</p>@endforelse</section>
<p class="muted">Pembayaran dan pengaturan akun masih menggunakan aplikasi lama.</p>
@endsection
