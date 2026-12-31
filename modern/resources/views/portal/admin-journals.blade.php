@extends('layouts.portal')
@section('title','Jurnal & materi kursus')
@section('content')
<p><a href="{{ route('portal.admin') }}">Kembali ke administrasi</a>
@if(config('portal.admin_exports')) · <a href="{{ route('portal.admin.export.donations') }}">Ekspor donasi CSV</a> · <a href="{{ route('portal.admin.export.payments') }}">Ekspor pembayaran CSV</a>@endif</p>
@if(session('success'))<p role="status">{{ session('success') }}</p>@endif
@if($errors->any())<p role="alert">{{ $errors->first() }}</p>@endif
<div class="admin__stats"><section class="admin__card"><div class="stat">{{ $totalTasks }}</div><div>Total tugas</div></section><section class="admin__card"><div class="stat">{{ $pendingTasks }}</div><div>Perlu dinilai</div></section><section class="admin__card"><div class="stat">{{ $materials->total() }}</div><div>Materi kursus</div></section></div>
<section class="admin__card"><h2>Tugas peserta</h2><div class="admin__table-wrap"><table class="admin__table admin__table"><thead><tr><th>Judul tugas</th><th>Peserta</th><th>Pengajar</th><th>Status</th><th>Nilai</th><th>Diunggah</th><th>Aksi</th></tr></thead><tbody>
@forelse($tasks as $task)
<tr><td>{{ $task->judul_jurnal }}<br><span class="muted">{{ ucfirst((string)($task->program_peserta??'')) }}</span></td>
<td>{{ $task->nama_peserta??'—' }}<br><span class="muted">Enrollment {{ trim((string)($task->enrollment_id??''))?:'—' }}</span></td>
<td>{{ $task->nama_guru??'—' }}<br><span class="muted">{{ trim((string)($task->staff_id??$task->id_pengajar??''))?:'—' }}</span></td>
<td>{{ ['acc'=>'ACC','revisi'=>'Perlu revisi','pending'=>'Menunggu penilaian'][$task->status_review]??$task->status_review }}
@if($task->dinilai_oleh)<br><span class="muted">oleh {{ preg_replace('/\s*\([^()]*\)$/','',$task->dinilai_oleh) }}</span>@endif
@if((int)$task->hapus_user===1||(int)$task->hapus_pengajar===1)<br><span class="muted">disembunyikan {{ (int)$task->hapus_user===1?'peserta':'' }}@if((int)$task->hapus_user===1&&(int)$task->hapus_pengajar===1) &amp; @endif{{ (int)$task->hapus_pengajar===1?'pengajar':'' }}</span>@endif</td>
<td>{{ $task->nilai?:'—' }}</td><td>{{ \Illuminate\Support\Carbon::parse($task->diunggah_pada)->format('d M Y, H:i') }}</td><td><a href="{{ route('portal.journal.download',$task->id) }}">Unduh tugas</a></td></tr>
@empty<tr><td colspan="7">Belum ada tugas peserta.</td></tr>@endforelse
</tbody></table></div>{{ $tasks->links() }}</section>
<section class="admin__card"><h2>Materi kursus</h2>
@if(config('portal.admin_academic_writes'))
<form class="admin__form" method="post" enctype="multipart/form-data" action="{{ route('portal.admin.journals.materials.store') }}">@csrf
<p><label class="admin__form-label" for="judul">Judul materi</label><br><input id="judul" name="judul" maxlength="255" required class="admin__input"></p>
<p><label class="admin__form-label" for="program">Program</label><br><select id="program" name="program" required class="admin__input"><option value="offline">Offline</option><option value="online">Online</option><option value="dauroh">Dauroh</option></select></p>
<p><label class="admin__form-label" for="file_materi">File PDF/DOC/DOCX, maksimal 10 MB</label><br><input id="file_materi" type="file" name="file_materi" accept=".pdf,.doc,.docx" required class="admin__input-file"></p><button class="admin__btn admin__btn--primary" type="submit">Tambah materi</button></form>
@else<p class="muted">Penambahan dan penghapusan materi dinonaktifkan secara default.</p>@endif
<div class="admin__table-wrap"><table class="admin__table admin__table"><thead><tr><th>Judul</th><th>Program</th><th>Pengunggah</th><th>Dibuat</th><th>Aksi</th></tr></thead><tbody>
@forelse($materials as $material)<tr><td>{{ $material->judul }}</td><td>{{ ucfirst($material->program) }}</td><td>{{ $material->diunggah_oleh?:'—' }}</td><td>{{ \Illuminate\Support\Carbon::parse($material->created_at)->format('d M Y, H:i') }}</td>
<td><a href="{{ route('portal.material.download',$material->id) }}">Unduh</a>@if(config('portal.admin_academic_writes'))<form class="admin__form" method="post" action="{{ route('portal.admin.journals.materials.delete',$material->id) }}" onsubmit="return confirm('Hapus materi ini?')">@csrf @method('delete')<button class="admin__btn admin__btn--primary" type="submit">Hapus</button></form>@endif</td></tr>
@empty<tr><td colspan="5">Belum ada materi kursus.</td></tr>@endforelse</tbody></table></div>{{ $materials->links() }}
</section>
@endsection
