@extends('layouts.portal')
@section('title', 'Dashboard')
@section('content')
<div class="admin__stats">
    <div class="admin__stat"><div class="admin__stat-icon admin__stat-icon--teal"><span class="material-symbols-rounded">groups</span></div><div><div class="admin__stat-num">{{ $summary->total_pendaftar ?? 0 }}</div><div class="admin__stat-label">Total Pendaftar</div></div></div>
    <div class="admin__stat"><div class="admin__stat-icon admin__stat-icon--amber"><span class="material-symbols-rounded">mark_email_unread</span></div><div><div class="admin__stat-num">{{ $summary->belum_dihubungi ?? 0 }}</div><div class="admin__stat-label">Belum Dihubungi</div></div></div>
    <div class="admin__stat"><div class="admin__stat-icon admin__stat-icon--blue"><span class="material-symbols-rounded">schedule</span></div><div><div class="admin__stat-num">{{ $summary->pembayaran_pending ?? 0 }}</div><div class="admin__stat-label">Pembayaran Pending</div></div></div>
    <div class="admin__stat"><div class="admin__stat-icon admin__stat-icon--green"><span class="material-symbols-rounded">savings</span></div><div><div class="admin__stat-num">Rp{{ number_format((int)($summary->pemasukan ?? 0), 0, ',', '.') }}</div><div class="admin__stat-label">Pemasukan Lunas</div></div></div>
</div>
@if(!config('portal.finance_pilot'))
<div class="admin__alert admin__alert--warning" role="status">Aksi konfirmasi pembayaran dinonaktifkan. Dashboard ini hanya menampilkan ringkasan.</div>
@endif
<section class="admin-dashboard-grid" aria-label="Prioritas operasional">
    <div class="admin__card">
        <div class="admin__card-title"><span>Perlu Ditindaklanjuti</span><span class="admin__badge admin__badge--amber">{{ (int)($summary->belum_dihubungi ?? 0) + (int)($summary->pembayaran_pending ?? 0) + $pendingTasks }} item</span></div>
        <div class="admin__action-list">
            <a class="admin__action-item" href="{{ route('portal.admin.enrollments') }}"><span class="admin__action-icon admin__action-icon--amber material-symbols-rounded">mark_email_unread</span><span><strong>{{ $summary->belum_dihubungi ?? 0 }} pendaftar belum dihubungi</strong><small>Hubungi dan tandai statusnya</small></span><span class="material-symbols-rounded admin__action-arrow">chevron_right</span></a>
            <a class="admin__action-item" href="{{ route('portal.admin') }}"><span class="admin__action-icon admin__action-icon--blue material-symbols-rounded">payments</span><span><strong>{{ $summary->pembayaran_pending ?? 0 }} pembayaran pending</strong><small>Periksa status pembayaran</small></span><span class="material-symbols-rounded admin__action-arrow">chevron_right</span></a>
            <a class="admin__action-item" href="{{ route('portal.admin.journals') }}"><span class="admin__action-icon admin__action-icon--green material-symbols-rounded">rate_review</span><span><strong>{{ $pendingTasks }} tugas perlu dinilai</strong><small>Berikan nilai atau minta revisi</small></span><span class="material-symbols-rounded admin__action-arrow">chevron_right</span></a>
            <a class="admin__action-item" href="{{ route('portal.admin.agenda') }}"><span class="admin__action-icon admin__action-icon--slate material-symbols-rounded">calendar_month</span><span><strong>{{ $upcomingAgenda }} agenda mendatang</strong><small>Pastikan jadwal dan cakupan peserta tepat</small></span><span class="material-symbols-rounded admin__action-arrow">chevron_right</span></a>
        </div>
    </div>
    <div class="admin__card">
        <div class="admin__card-title">Akses Cepat</div>
        <div class="admin__quick-actions">
            <a href="{{ route('portal.admin.articles') }}#article-form"><span class="material-symbols-rounded">edit_note</span><span>Tulis Artikel</span></a>
            <a href="{{ route('portal.admin.enrollments') }}"><span class="material-symbols-rounded">groups</span><span>Data Pendaftar</span></a>
            <a href="{{ route('portal.admin') }}"><span class="material-symbols-rounded">payments</span><span>Konfirmasi Bayar</span></a>
            <a href="{{ route('portal.admin.journals') }}"><span class="material-symbols-rounded">assignment</span><span>Nilai Tugas</span></a>
            <a href="{{ route('portal.admin.agenda') }}"><span class="material-symbols-rounded">event_available</span><span>Tambah Agenda</span></a>
        </div>
    </div>
</section>
<section class="admin__card">
    <div class="admin__card-title">Ringkasan Program</div>
    <div class="admin__table-wrap"><table class="admin__table"><thead><tr><th>Program</th><th>Pendaftar</th><th>Sudah Lunas</th><th>Konversi</th><th>Pemasukan Lunas</th></tr></thead><tbody>
    @foreach($programs as $program)
        @php($conversion = $program['pendaftar'] ? round(($program['lunas'] / $program['pendaftar']) * 100) : 0)
        <tr><td><strong>{{ $program['label'] }}</strong></td><td>{{ $program['pendaftar'] }}</td><td>{{ $program['lunas'] }}</td><td>{{ $conversion }}%</td><td><strong>Rp{{ number_format($program['pemasukan'], 0, ',', '.') }}</strong></td></tr>
    @endforeach
    </tbody></table></div>
</section>
<section class="admin-dashboard-grid admin-dashboard-grid--bottom">
    <div class="admin__card"><div class="admin__card-title">Aktivitas Terbaru</div>
        @forelse($activity as $item)
        <a class="admin__activity" href="{{ $item['href'] }}"><span class="material-symbols-rounded">{{ $item['icon'] }}</span><span><strong>{{ $item['text'] }}</strong><small>{{ \Illuminate\Support\Carbon::parse($item['time'])->format('d M Y, H:i') }}</small></span></a>
        @empty<div class="admin__empty">Belum ada aktivitas yang tercatat.</div>@endforelse
    </div>
    <div class="admin__card"><div class="admin__card-title">Antrian Pembayaran</div>
        @forelse($paymentQueue as $item)
        <a class="admin__mini-list" href="{{ route('portal.admin') }}"><strong>{{ $item->nama }}</strong><small>{{ ucfirst($item->program) }} · Rp{{ number_format((int)$item->biaya, 0, ',', '.') }}</small><span class="admin__badge">{{ ucfirst($item->status_pembayaran) }}</span></a>
        @empty<div class="admin__empty">Tidak ada pembayaran dalam antrian.</div>@endforelse
    </div>
</section>
@endsection
