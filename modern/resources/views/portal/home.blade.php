<!doctype html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>MyAlmutqon</title></head>
<body style="font-family:system-ui;margin:24px;color:#17251d">
<p style="color:#166534;font-weight:700">MYALMUTQON · PILOT</p>
<h1>Selamat datang, {{ $account->name }}</h1>
<p>Peran: {{ $account->peran }} · Member ID: {{ $account->member_id ?? '—' }}</p>
@if ($account->staff_id)<p>Staff ID: {{ $account->staff_id }}</p>@endif
<nav aria-label="Area akun">
@if ($account->peran === 'user')<a href="{{ route('portal.student') }}">Area peserta</a>@endif
@if (in_array($account->peran, \App\Models\User::STAFF_ROLES, true))<a href="{{ route('portal.teacher') }}">Area pengajar</a>@endif
@if ($account->peran === 'direktur')<a href="{{ route('portal.director') }}">Area direktur</a>@endif
@if ($account->peran === 'admin')<a href="{{ route('portal.admin') }}">Area admin</a>@endif
</nav>
<p>Halaman ini adalah fondasi otorisasi. Dashboard akademik belum dipindahkan.</p>
<form method="post" action="{{ route('logout') }}">@csrf<button>Keluar</button></form>
</body></html>
