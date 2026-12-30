<!doctype html>
<html lang="id">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>@yield('title') | MyAlmutqon</title>
<link rel="stylesheet" href="{{ asset('build/app.css') }}">
<style>
:root{color-scheme:light dark;--surface:#fff;--bg:#f5f7f5;--ink:#17251d;--line:#dce4dc;--green:#166534}
*{box-sizing:border-box}body{font-family:system-ui,sans-serif;margin:0;background:var(--bg);color:var(--ink)}a{color:var(--green)}header{background:var(--surface);border-bottom:1px solid var(--line);padding:16px 24px;display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap}main{max-width:1100px;margin:auto;padding:24px}h1{font-size:26px}h2{font-size:17px}.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:12px}.panel{background:var(--surface);border:1px solid var(--line);border-radius:10px;padding:18px;margin:12px 0}.stat{font-size:26px;font-weight:700}.table{overflow-x:auto}table{width:100%;border-collapse:collapse;text-align:left}th,td{padding:10px;border-bottom:1px solid var(--line)}button{padding:8px 14px;border:1px solid var(--line);border-radius:6px;background:var(--surface);color:var(--ink)}.muted{opacity:.75}
@media(prefers-color-scheme:dark){:root{--surface:#18231c;--bg:#101812;--ink:#e4eee6;--line:#374b3b;--green:#86c89a}}
</style></head><body>
<header><strong>MYALMUTQON</strong><nav><a href="{{ route('portal') }}">Beranda akun</a> · <a href="{{ route('home') }}">Katalog</a> · <a href="{{ route('portal.profile') }}">Profil</a></nav><form method="post" action="{{ route('logout') }}">@csrf<button>Keluar</button></form></header>
<main><p class="muted">Portal pilot · {{ $account->name }}</p><h1>@yield('title')</h1>@yield('content')</main>
</body></html>
