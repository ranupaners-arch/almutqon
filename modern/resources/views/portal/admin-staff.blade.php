@extends('layouts.portal')
@section('title','Data pengajar')
@section('content')
<p><a href="{{ route('portal.admin') }}">Kembali ke administrasi</a></p>
@if(session('success'))<p role="status">{{ session('success') }}</p>@endif
@if(session('sync_warning'))<p role="status">{{ session('sync_warning') }}</p>@endif
@if(session('reset_password'))<section class="panel" role="alert"><h2>Password baru</h2><p>Berikan satu kali secara aman: <code>{{ session('reset_password') }}</code></p></section>@endif
@if($errors->any())<p role="alert">{{ $errors->first() }}</p>@endif
<div class="grid"><section class="panel"><div class="stat">{{ $total }}</div><div>Tenaga staf</div></section><section class="panel"><div class="stat">{{ $active }}</div><div>Akses aktif</div></section><section class="panel"><div class="stat">{{ $directors }}</div><div>Direktur</div></section><section class="panel"><div class="stat">{{ $coordinators }}</div><div>Koordinator</div></section></div>
<section class="panel"><h2>Tambah atau promosikan akun</h2>
@if(config('portal.admin_staff_writes'))
<form method="post" action="{{ route('portal.admin.staff.upsert') }}">@csrf
<p><label for="staff-name">Nama lengkap</label><br><input id="staff-name" name="nama" maxlength="100" required></p>
<p><label for="staff-email">Email</label><br><input id="staff-email" name="email" type="email" maxlength="150" required></p>
<p><label for="staff-password">Password akun baru</label><br><input id="staff-password" name="password" type="password" minlength="6"><small>Diabaikan jika email sudah terdaftar.</small></p>
<p><label for="staff-role">Peran</label><br><select id="staff-role" name="peran" required>
<option value="admin">Admin</option><option value="direktur">Direktur</option><option value="koor_mubtadi">Koordinator Marhalah Mubtadi'</option><option value="koor_mutawassith">Koordinator Marhalah Mutawassith</option><option value="koor_mahir">Koordinator Marhalah Mahir</option><option value="koor_mutafawwiq">Koordinator Marhalah Mutafawwiq</option><option value="pengajar">Pengajar</option>
</select></p><button type="submit">Simpan staf</button></form>
@else<p class="muted">Perubahan akun staf dinonaktifkan secara default.</p>@endif
</section>
<section class="panel"><h2>Daftar staf</h2><div class="table"><table><thead><tr><th>Identitas</th><th>Nama dan email</th><th>Peran</th><th>Status</th><th>Verif</th><th>Aksi</th></tr></thead><tbody>
@forelse($staff as $person)
<tr><td>Staff ID: {{ trim((string)($person->staff_id??''))?:'—' }}<br><span class="muted">ID lama: {{ $person->id_pengajar?:'—' }}</span></td><td>{{ $person->name }}<br><span class="muted">{{ $person->email }}</span></td>
<td>{{ ['admin'=>'Admin','direktur'=>'Direktur','koor_mubtadi'=>"Koordinator Marhalah Mubtadi'",'koor_mutawassith'=>'Koordinator Marhalah Mutawassith','koor_mahir'=>'Koordinator Marhalah Mahir','koor_mutafawwiq'=>'Koordinator Marhalah Mutafawwiq','pengajar'=>'Pengajar'][$person->peran]??$person->peran }}</td>
<td>{{ (int)$person->aktif===1?'Aktif':'Dicabut' }}</td><td>@if($person->peran==='direktur')Manual di Verif @elseif($person->verif_staff_id)ID {{ $person->verif_staff_id }}@else Belum tersinkron @endif</td>
<td>@if(config('portal.admin_staff_writes'))
<form method="post" action="{{ route('portal.admin.staff.toggle',$person->id) }}">@csrf<button type="submit">{{ (int)$person->aktif===1?'Revoke':'Aktifkan' }}</button></form>
<form method="post" action="{{ route('portal.admin.staff.reset',$person->id) }}" onsubmit="return confirm('Reset password staf ini?')">@csrf<button type="submit">Reset sandi</button></form>
<form method="post" action="{{ route('portal.admin.staff.delete',$person->id) }}" onsubmit="return confirm('Hapus staf ini permanen?')">@csrf @method('delete')<button type="submit">Hapus</button></form>
@else<span class="muted">Aksi dinonaktifkan</span>@endif</td></tr>
@empty<tr><td colspan="6">Belum ada staf.</td></tr>@endforelse
</tbody></table></div>{{ $staff->links() }}</section>
@endsection
