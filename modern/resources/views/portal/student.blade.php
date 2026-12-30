@extends('layouts.portal')
@section('title','Dashboard Peserta')
@section('content')
<div class="grid"><section class="panel"><div class="stat">{{ $paid->count() }}</div>Program aktif</section><section class="panel"><div class="stat">{{ $materials->count() }}</div>Materi ditampilkan</section><section class="panel"><div class="stat">{{ $tasks->count() }}</div>Tugas ditampilkan</section></div>
<section class="panel"><h2>Pendaftaran & kehadiran</h2><div class="table"><table><thead><tr><th>Program</th><th>Enrollment ID</th><th>Pembayaran</th><th>Kehadiran</th></tr></thead><tbody>
@forelse($enrollments as $row)<tr><td>{{ $row->program }} {{ $row->metode }}</td><td>{{ $row->enrollment_id ?? '—' }}</td><td>{{ $row->status_pembayaran }} · Rp{{ number_format($row->biaya,0,',','.') }}</td><td>@if($attendance->has($row->id)){{ round(100*$attendance[$row->id]->hadir/$attendance[$row->id]->total) }}% @else — @endif</td></tr>@empty<tr><td colspan="4">Belum ada pendaftaran.</td></tr>@endforelse
</tbody></table></div></section>
<section class="panel"><h2>Materi kursus</h2>@forelse($materials as $row)<p>{{ $row->judul }} <small>{{ $row->program }}</small></p>@empty<p>Belum ada materi dari program lunas.</p>@endforelse</section>
<section class="panel"><h2>Agenda terdekat</h2>@forelse($agenda as $row)<p>{{ $row->tanggal }} · {{ $row->judul }}</p>@empty<p>Belum ada agenda.</p>@endforelse</section>
<section class="panel"><h2>Riwayat tugas</h2>@forelse($tasks as $row)<p>{{ $row->judul_jurnal }} · {{ $row->status_review }} · {{ $row->nilai ?? '—' }}</p>@empty<p>Belum ada tugas.</p>@endforelse</section>
<p class="muted">Tampilan baca-saja. Unduh, unggah, pembayaran dan pengaturan akun tetap di aplikasi lama.</p>
@endsection
