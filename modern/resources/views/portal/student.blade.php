@extends('account-portal')
@section('title', 'Materi Kursus')
@section('account-active', 'materi')
@section('content')
<div class="admin__stats">
    <div class="admin__stat"><div class="admin__stat-icon admin__stat-icon--teal"><span class="material-symbols-rounded">school</span></div><div><div class="admin__stat-num">{{ $paid->count() }}</div><div class="admin__stat-label">Program Aktif</div></div></div>
    <div class="admin__stat"><div class="admin__stat-icon admin__stat-icon--blue"><span class="material-symbols-rounded">folder_open</span></div><div><div class="admin__stat-num">{{ $materials->count() }}</div><div class="admin__stat-label">Materi Tersedia</div></div></div>
    <div class="admin__stat"><div class="admin__stat-icon admin__stat-icon--amber"><span class="material-symbols-rounded">upload_file</span></div><div><div class="admin__stat-num">{{ $tasks->count() }}</div><div class="admin__stat-label">Tugas Diunggah</div></div></div>
</div>
<div class="admin__card">
    <a class="admin__btn admin__btn--outline admin__btn--sm" href="{{ route('portal.profile') }}">Profil Saya</a>
    @if(config('portal.finance_pilot'))<a class="admin__btn admin__btn--outline admin__btn--sm" href="{{ route('portal.enrollments') }}">Pendaftaran Saya</a>@endif
</div>

@if(session('success'))<div class="admin__alert admin__alert--success" role="status">{{ session('success') }}</div>@endif
@if($errors->any())<div class="admin__alert admin__alert--error" role="alert">{{ $errors->first() }}</div>@endif

<div class="admin__card" id="pendaftaran">
    <div class="admin__card-title">Pendaftaran &amp; Kehadiran Saya</div>
    <div class="admin__table-wrap">
        <table class="admin__table">
            <thead><tr><th>Program</th><th>Enrollment ID</th><th>Pembayaran</th><th>Kehadiran</th></tr></thead>
            <tbody>
            @forelse($enrollments as $row)
                <tr>
                    <td><strong>{{ ucfirst($row->program) }} {{ $row->metode }}</strong></td>
                    <td>{{ $row->enrollment_id ?: '—' }}</td>
                    <td>{{ $row->status_pembayaran }} · Rp{{ number_format($row->biaya, 0, ',', '.') }}
                        @if($row->status_pembayaran === 'lunas' && $row->no_invoice !== '')
                            <br><a href="{{ route('portal.receipt', $row->id) }}">Struk</a>
                        @endif
                    </td>
                    <td>@if($attendance->has($row->id)){{ round(100 * $attendance[$row->id]->hadir / $attendance[$row->id]->total) }}%@else—@endif</td>
                </tr>
            @empty<tr><td colspan="4">Belum ada pendaftaran.</td></tr>@endforelse
            </tbody>
        </table>
    </div>
    @if(config('portal.finance_pilot'))<p><a class="admin__btn admin__btn--outline admin__btn--sm" href="{{ route('portal.enrollments') }}">Pendaftaran Saya</a></p>@endif
</div>

<div class="admin__card" id="materi">
    <div class="admin__card-title">Materi Kursus</div>
    <p>Sesuai program yang Anda ikuti. Klik Unduh untuk menyimpan.</p>
    @forelse($materials as $material)
        <div class="admin__activity">
            <strong>{{ $material->judul }}</strong>
            <small>{{ ucfirst($material->program) }} · {{ \Illuminate\Support\Carbon::parse($material->created_at)->format('d M Y') }}</small>
            <a class="admin__btn admin__btn--outline admin__btn--sm" href="{{ route('portal.material.download', $material->id) }}">Unduh</a>
        </div>
    @empty
        <div class="admin__empty"><span class="material-symbols-rounded">folder_open</span>Belum ada materi untuk program Anda. Silakan cek kembali nanti.</div>
    @endforelse
</div>

<div class="admin__card">
    <div class="admin__card-title">Agenda Terdekat</div>
    @forelse($agenda as $item)
        <div class="admin__activity"><strong>{{ $item->judul }}</strong><small>{{ \Illuminate\Support\Carbon::parse($item->tanggal)->format('d M Y') }} · {{ ucfirst($item->cakupan) }}</small></div>
    @empty
        <div class="admin__empty"><span class="material-symbols-rounded">event_upcoming</span>Belum ada agenda mendatang.</div>
    @endforelse
    <a class="admin__btn admin__btn--outline admin__btn--sm" href="{{ route('portal.student.calendar') }}">Kalender</a>
</div>

<div class="admin__card" id="riwayat-tugas">
    <div class="admin__card-title">Riwayat Tugas Saya</div>
    @forelse($tasks as $task)
        <div class="admin__activity">
            <strong>{{ $task->judul_jurnal }}</strong>
            <small>{{ $task->status_review }} · Nilai {{ $task->nilai ?? '—' }}</small>
            <a class="admin__btn admin__btn--outline admin__btn--sm" href="{{ route('portal.journal.download', $task->id) }}">Unduh</a>
            <form method="post" action="{{ route('portal.tasks.hide', $task->id) }}">@csrf<button type="submit" class="admin__btn admin__btn--outline admin__btn--sm">Sembunyikan</button></form>
        </div>
    @empty
        <div class="admin__empty"><span class="material-symbols-rounded">history</span>Belum ada tugas.</div>
    @endforelse
    <a class="admin__btn admin__btn--primary" href="{{ route('portal.upload') }}">Unggah Tugas</a>
</div>
@endsection
