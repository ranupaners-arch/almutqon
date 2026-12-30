<!doctype html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Pemulihan | MyAlmutqon</title></head>
<body style="font-family:system-ui;background:#f5f7f5;color:#17251d;margin:0;padding:24px">
<main style="max-width:400px;margin:8vh auto;background:white;border:1px solid #dce4dc;border-radius:12px;padding:24px">
<p style="color:#166534;font-weight:700">AL MUTQON · PILOT</p>
<h1>Pemulihan akun peserta</h1>
<p>Untuk akun staf, hubungi pengelola.</p>
@if (session('status'))<p role="status">{{ session('status') }}</p>@endif
@if ($errors->any())<p role="alert">{{ $errors->first() }}</p>@endif
<form method="post" action="{{ route($reset ? 'recovery.reset' : 'recovery.request') }}">
@csrf
@if ($reset)
<input type="hidden" name="token" value="{{ $token }}">
<p><label>Password baru (6 karakter hingga 72 byte)<br><input type="password" name="password" required minlength="6" autocomplete="new-password"></label></p>
<p><label>Konfirmasi password<br><input type="password" name="password_confirmation" required autocomplete="new-password"></label></p>
<button>Simpan password</button>
@else
<p><label>Email peserta<br><input name="email" type="email" required autocomplete="email"></label></p>
<button>Kirim tautan</button>
@endif
</form>
<p><a href="{{ route('login') }}">Kembali ke halaman masuk</a></p>
</main></body></html>
