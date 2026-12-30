<!doctype html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Masuk | MyAlmutqon</title></head>
<body style="font-family:system-ui;background:#f5f7f5;color:#17251d;margin:0;padding:24px">
<main style="max-width:400px;margin:8vh auto;background:white;border:1px solid #dce4dc;border-radius:12px;padding:24px">
<p style="color:#166534;font-weight:700">AL MUTQON · PILOT</p>
@if (session('status'))<p role="status">{{ session('status') }}</p>@endif
@if (config('recovery.enabled'))<a href="{{ route('recovery.request') }}">Lupa password peserta?</a>@endif
<h1>Masuk MyAlmutqon</h1>
<p>Belum punya akun? <a href="{{ route('register') }}">Daftar sebagai peserta</a></p>
@if ($errors->any())<p role="alert">{{ $errors->first() }}</p>@endif
@if (config('integrations.google_oauth.enabled'))
<p><a href="{{ route('auth.google.redirect') }}">Masuk dengan Google</a></p>
@endif
<form method="post" action="{{ url('/login') }}">
@csrf
<label for="identity">Email / Staff ID / ID Pengajar</label>
<input id="identity" name="identity" value="{{ old('identity') }}" autocomplete="username" required maxlength="254" style="box-sizing:border-box;width:100%;padding:12px;margin:8px 0 16px">
<label for="password">Password</label>
<input id="password" name="password" type="password" autocomplete="current-password" required style="box-sizing:border-box;width:100%;padding:12px;margin:8px 0 16px">
<button style="background:#166534;color:white;border:0;padding:12px 24px;border-radius:6px">Masuk</button>
</form></main></body></html>
