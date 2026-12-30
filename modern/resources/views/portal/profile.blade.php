@extends('layouts.portal')
@section('title','Profil Saya')
@section('content')
@if(session('success'))<p role="status">{{ session('success') }}</p>@endif
@if($errors->any())<p role="alert">{{ $errors->first() }}</p>@endif
<section class="panel">
<h2>Nama dan foto profil</h2>
@if($account->avatar)<p><img src="{{ asset($account->avatar) }}" alt="Foto profil" width="96" height="96" style="object-fit:cover;border-radius:50%"></p>@else<p aria-label="Foto profil belum tersedia">{{ mb_strtoupper(mb_substr($account->name ?: '?',0,1)) }}</p>@endif
<form method="post" action="{{ route('portal.profile.update') }}" enctype="multipart/form-data">
@csrf
<p><label for="name">Nama lengkap</label><br><input id="name" name="name" value="{{ old('name',$account->name) }}" maxlength="255" required></p>
<p><label for="avatar">Foto profil (JPG/PNG/WebP, maksimal 1 MB)</label><br><input id="avatar" type="file" name="avatar" accept="image/jpeg,image/png,image/webp"></p>
<button type="submit">Simpan profil</button>
</form>
</section>
<section class="panel">
<h2>Email akun</h2><p>Email digunakan untuk login dan pemulihan akun.</p>
<form method="post" action="{{ route('portal.profile.email') }}" autocomplete="off">
@csrf
<p><label for="email">Email baru</label><br><input id="email" type="email" name="email" value="{{ old('email',$account->email) }}" maxlength="150" required></p>
<p><label for="password_saat_ini">Password saat ini</label><br><input id="password_saat_ini" type="password" name="password_saat_ini" autocomplete="current-password"></p>
<p class="muted">Password saat ini diperlukan untuk akun dengan password. Akun Google dapat mengosongkannya.</p>
<button type="submit">Simpan email</button>
</form>
</section>
@endsection
