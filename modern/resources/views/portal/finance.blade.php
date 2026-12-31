@extends('layouts.portal')
@section('title','Pendaftaran & pembayaran')
@section('content')
<p><a href="{{ route('portal.admin.agenda') }}">Kelola agenda</a> · <a href="{{ route('portal.admin.articles') }}">Kelola artikel</a> · <a href="{{ route('portal.admin.enrollments') }}">Pendaftar</a> · <a href="{{ route('portal.admin.donations') }}">Donasi</a> · <a href="{{ route('portal.admin.journals') }}">Jurnal &amp; materi</a> · <a href="{{ route('portal.admin.staff') }}">Data pengajar</a>
@if(config('portal.admin_exports')) · <a href="{{ route('portal.admin.export.donations') }}">Ekspor donasi CSV</a> · <a href="{{ route('portal.admin.export.payments') }}">Ekspor pembayaran CSV</a>@endif</p>
<p class="muted">Pilot administrasi. Konfirmasi tidak mengirim notifikasi dan tidak menghubungi Verif secara langsung.</p>
@if(session('success'))<p role="status">{{ session('success') }}</p>@endif
@if($errors->any())<p role="alert">{{ $errors->first() }}</p>@endif
<section class="admin__card"><div class="admin__table-wrap"><table class="admin__table"><thead><tr><th>Peserta</th><th>Program</th><th>Biaya</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
@forelse($rows as $row)<tr><td>{{ $row->nama }}<br>{{ $row->enrollment_id }}</td><td>{{ $row->program }} {{ $row->metode }}</td><td>Rp{{ number_format($row->biaya,0,',','.') }}</td><td>{{ $row->status_pembayaran }} · {{ $row->verif_status ?? '—' }}</td>
<td>@if($row->status_pembayaran==='lunas')
<a href="{{ route('portal.receipt',$row->id) }}">Struk</a>
@if(config('portal.finance_pilot'))<form method="post" action="{{ route('portal.payment.cancel',$row->id) }}">@csrf<button>Batalkan</button></form>@endif
@elseif(config('portal.finance_pilot'))<form method="post" action="{{ route('portal.payment.confirm',$row->id) }}">@csrf<select name="metode" class="admin__input"><option value="bank">Bank</option><option value="qris">QRIS</option><option value="ewallet">E-wallet</option></select><button>Konfirmasi</button></form>@endif</td></tr>
@empty<tr><td colspan="5">Belum ada pendaftaran.</td></tr>@endforelse</tbody></table></div></section>
@if($rows->previousPageUrl())<a href="{{ $rows->previousPageUrl() }}">Sebelumnya</a>@endif @if($rows->nextPageUrl())<a href="{{ $rows->nextPageUrl() }}">Selanjutnya</a>@endif
@endsection
