@extends('layouts.portal')
@section('title','SDM & Kinerja')
@section('content')
<p><a href="{{ route('portal.director') }}">Kembali ke dashboard direktur</a></p>
@if(session('success'))<p role="status">{{ session('success') }}</p>@endif
@if($errors->any())<p role="alert">{{ $errors->first() }}</p>@endif
<div class="admin__stats">
<section class="admin__card"><div class="stat">{{ $taskCounts['pending'] ?? 0 }}</div>Menunggu penilaian</section>
<section class="admin__card"><div class="stat">{{ $taskCounts['acc'] ?? 0 }}</div>Tugas ACC</section>
<section class="admin__card"><div class="stat">{{ $materialCounts->sum() }}</div>Materi · {{ $materialCounts->count() }} program</section>
<section class="admin__card"><div class="stat">{{ $agendaCount }}</div>Agenda mendatang</section>
<section class="admin__card"><div class="stat">{{ $paymentCounts['lunas'] ?? 0 }}/{{ $paymentCounts->sum() }}</div>Pendaftar lunas / total</section>
</div>
<section class="admin__card"><h2>Kontroling SDM</h2><div class="admin__table-wrap"><table class="admin__table admin__table"><thead><tr><th>ID staf</th><th>Nama / Email</th><th>Peran</th><th>Status</th><th>Tugas dinilai</th><th>Aksi</th></tr></thead><tbody>
@forelse($staffList as $member)
<tr><td>{{ $member->staff_id ?: '—' }}</td><td>{{ $member->name }}<br><small>{{ $member->email }}</small></td><td>{{ $member->peran }}</td><td>{{ $member->aktif ? 'Aktif':'Dicabut' }}</td><td>{{ $graded[$member->name.' ('.($member->id_pengajar ?: '-').')'] ?? 0 }}</td>
<td>@if((int)$member->id===(int)$account->id)Anda @else<form class="admin__form" method="post" action="{{ route('portal.staff-performance') }}">@csrf<input type="hidden" name="toggle_aktif" value="{{ $member->id }}"><button class="admin__btn admin__btn--primary">{{ $member->aktif?'Revoke':'Aktifkan' }}</button></form>@endif</td></tr>
@empty<tr><td colspan="6">Belum ada tenaga pengajar.</td></tr>@endforelse
</tbody></table></div></section>
@endsection
