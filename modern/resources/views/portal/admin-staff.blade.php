@extends('layouts.portal')
@section('title','Data pengajar')
@section('content')
<p><a href="{{ route('portal.admin') }}">Kembali ke administrasi</a></p>
@if(session('success'))<p role="status">{{ session('success') }}</p>@endif
@if(session('sync_warning'))<p role="status">{{ session('sync_warning') }}</p>@endif
@if(session('reset_password'))<section class="admin__card" role="alert"><h2>Password baru</h2><p>Berikan satu kali secara aman: <code>{{ session('reset_password') }}</code></p></section>@endif
@if($errors->any())<p role="alert">{{ $errors->first() }}</p>@endif
<div class="admin__stats"><div class="admin__stat"><div class="admin__stat-icon admin__stat-icon--teal"><span class="material-symbols-rounded" aria-hidden="true">groups</span></div><div><div class="admin__stat-num">{{ $total }}</div><div class="admin__stat-label">Tenaga staf</div></div></div><div class="admin__stat"><div class="admin__stat-icon admin__stat-icon--green"><span class="material-symbols-rounded" aria-hidden="true">verified_user</span></div><div><div class="admin__stat-num">{{ $active }}</div><div class="admin__stat-label">Akses aktif</div></div></div><div class="admin__stat"><div class="admin__stat-icon admin__stat-icon--blue"><span class="material-symbols-rounded" aria-hidden="true">supervisor_account</span></div><div><div class="admin__stat-num">{{ $directors }}</div><div class="admin__stat-label">Direktur</div></div></div><div class="admin__stat"><div class="admin__stat-icon admin__stat-icon--amber"><span class="material-symbols-rounded" aria-hidden="true">groups</span></div><div><div class="admin__stat-num">{{ $coordinators }}</div><div class="admin__stat-label">Koordinator</div></div></div></div>
<section class="admin__card"><h2>Tambah atau promosikan akun</h2>
@if(config('portal.admin_staff_writes'))
<form class="admin__form" method="post" action="{{ route('portal.admin.staff.upsert') }}">@csrf
<p><label class="admin__form-label" for="staff-name">Nama lengkap</label><br><input id="staff-name" name="nama" maxlength="100" required class="admin__input"></p>
<p><label class="admin__form-label" for="staff-email">Email</label><br><input id="staff-email" name="email" type="email" maxlength="150" required class="admin__input"></p>
<p><label class="admin__form-label" for="staff-password">Password akun baru</label><br><input id="staff-password" name="password" type="password" minlength="6" class="admin__input"><small>Diabaikan jika email sudah terdaftar.</small></p>
<p><label class="admin__form-label" for="staff-role">Peran</label><br><select id="staff-role" name="peran" required class="admin__input">
<option value="admin">Admin</option><option value="direktur">Direktur</option><option value="koor_mubtadi">Koordinator Marhalah Mubtadi'</option><option value="koor_mutawassith">Koordinator Marhalah Mutawassith</option><option value="koor_mahir">Koordinator Marhalah Mahir</option><option value="koor_mutafawwiq">Koordinator Marhalah Mutafawwiq</option><option value="pengajar">Pengajar</option>
</select></p><button class="admin__btn admin__btn--primary" type="submit">Simpan staf</button></form>
@else<p class="muted">Perubahan akun staf dinonaktifkan secara default.</p>@endif
</section>
<section class="admin__card"><h2>Daftar staf</h2><div class="admin__table-wrap"><table class="admin__table admin__table"><thead><tr><th>Identitas</th><th>Nama dan email</th><th>Peran</th><th>Status</th><th>Verif</th><th>Aksi</th></tr></thead><tbody>
@forelse($staff as $person)
<tr><td>Staff ID: {{ trim((string)($person->staff_id??''))?:'—' }}<br><span class="muted">ID lama: {{ $person->id_pengajar?:'—' }}</span></td><td>{{ $person->name }}<br><span class="muted">{{ $person->email }}</span></td>
<td>{{ ['admin'=>'Admin','direktur'=>'Direktur','koor_mubtadi'=>"Koordinator Marhalah Mubtadi'",'koor_mutawassith'=>'Koordinator Marhalah Mutawassith','koor_mahir'=>'Koordinator Marhalah Mahir','koor_mutafawwiq'=>'Koordinator Marhalah Mutafawwiq','pengajar'=>'Pengajar'][$person->peran]??$person->peran }}</td>
<td>{{ (int)$person->aktif===1?'Aktif':'Dicabut' }}</td><td>@if($person->peran==='direktur')Manual di Verif @elseif($person->verif_staff_id)ID {{ $person->verif_staff_id }}@else Belum tersinkron @endif</td>
<td>@if(config('portal.admin_staff_writes'))
<form class="admin__form" method="post" action="{{ route('portal.admin.staff.toggle',$person->id) }}">@csrf<button class="admin__btn admin__btn--primary" type="submit">{{ (int)$person->aktif===1?'Revoke':'Aktifkan' }}</button></form>
<form class="admin__form" method="post" action="{{ route('portal.admin.staff.reset',$person->id) }}" onsubmit="return confirm('Reset password staf ini?')">@csrf<button class="admin__btn admin__btn--primary" type="submit">Reset sandi</button></form>
<form class="admin__form" method="post" action="{{ route('portal.admin.staff.delete',$person->id) }}" onsubmit="return confirm('Hapus staf ini permanen?')">@csrf @method('delete')<button class="admin__btn admin__btn--primary" type="submit">Hapus</button></form>
@else<span class="muted">Aksi dinonaktifkan</span>@endif</td></tr>
@empty<tr><td colspan="6">Belum ada staf.</td></tr>@endforelse
</tbody></table></div>{{ $staff->links() }}</section>
@endsection
