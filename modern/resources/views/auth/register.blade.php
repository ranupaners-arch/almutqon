<!doctype html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Daftar | MyAlmutqon</title></head>
<body style="font-family:system-ui;background:#f5f7f5;color:#17251d;margin:0;padding:24px">
<main style="max-width:400px;margin:8vh auto;background:white;border:1px solid #dce4dc;border-radius:12px;padding:24px">
<p style="color:#166534;font-weight:700">AL MUTQON · PILOT</p>
<h1>Daftar MyAlmutqon</h1>
<p>Sudah punya akun? <a href="{{ route('login') }}">Masuk</a></p>
@if ($errors->any())<p role="alert">{{ $errors->first() }}</p>@endif
<form method="post" action="{{ route('register') }}">
@csrf
<p><label>Nama lengkap<br><input name="name" autocomplete="name" maxlength="100" required value="{{ old('name') }}"></label></p>
<p><label>Email<br><input type="email" name="email" autocomplete="email" maxlength="150" required value="{{ old('email') }}"></label></p>
<label for="password">Password (minimal 6 karakter, maksimal 72 byte)</label>
<input id="password" name="password" type="password" autocomplete="new-password" required style="box-sizing:border-box;width:100%;padding:12px;margin:8px 0 16px">
<button style="background:#166534;color:white;border:0;padding:12px 24px;border-radius:6px">Daftar</button>
</form></main></body></html>
