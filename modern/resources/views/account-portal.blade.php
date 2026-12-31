@php
    $activeMenu = trim($__env->yieldContent('account-active')) ?: 'materi';
    $accountPrograms = \Illuminate\Support\Facades\DB::table('pendaftar')
        ->where(fn ($query) => $query->where('user_id', $account->id)
            ->orWhere(fn ($legacy) => $legacy->whereNull('user_id')->where('user_email', $account->email)))
        ->orderByDesc('id')
        ->limit(10)
        ->get(['program', 'metode', 'status_pembayaran']);
@endphp
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Akun Saya') — Akun Almutqon</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/favicon.png') }}">
    <link rel="shortcut icon" href="{{ asset('assets/favicon.ico') }}">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">

<style>
/* account-logout-style */
.admin__footer-logout button {
    appearance: none;
    display: flex;
    align-items: center;
    gap: 10px;
    width: 100%;
    border: 0;
    background: transparent;
    color: #CBD5E1;
    font: inherit;
    text-align: left;
    cursor: pointer;
}
.admin__footer-logout button .material-symbols-rounded {
    color: currentColor;
    font-size: 20px;
}
.admin__footer-logout button:focus-visible {
    outline: 2px solid currentColor;
    outline-offset: 2px;
}
</style>

</head>
<body>
<div class="admin">
    <aside class="admin__sidebar" id="adminSidebar">
        <a class="admin__brand" href="{{ route('home') }}">
            <img src="{{ asset('assets/1.png') }}" alt="Logo" class="admin__brand-img">
            <div><div class="admin__brand-text">AL MUTQON</div><div class="admin__brand-sub">AKUN SAYA</div></div>
        </a>
        <nav class="admin__nav" aria-label="Navigasi akun">
            @if($account->peran === 'user')
                <a href="{{ route('portal.student') }}#materi" class="admin__nav-link {{ $activeMenu === 'materi' ? 'active' : '' }}"><span class="material-symbols-rounded">folder_open</span>Materi Kursus</a>
                <a href="{{ route('portal.upload') }}" class="admin__nav-link {{ $activeMenu === 'unggah' ? 'active' : '' }}"><span class="material-symbols-rounded">upload_file</span>Unggah Tugas</a>
                <a href="{{ route('portal.student') }}#riwayat-tugas" class="admin__nav-link {{ $activeMenu === 'riwayat' ? 'active' : '' }}"><span class="material-symbols-rounded">history</span>Riwayat Tugas Saya</a>
                <a href="{{ route('portal.student.calendar') }}" class="admin__nav-link {{ $activeMenu === 'kalender' ? 'active' : '' }}"><span class="material-symbols-rounded">calendar_month</span>Kalender</a>
            @elseif(in_array($account->peran, \App\Models\User::STAFF_ROLES, true))
                <a href="{{ route('portal.teacher') }}" class="admin__nav-link"><span class="material-symbols-rounded">school</span>Area Pengajar</a>
                @if($account->peran === 'direktur')<a href="{{ route('portal.director') }}" class="admin__nav-link"><span class="material-symbols-rounded">admin_panel_settings</span>Area Direktur</a>@endif
                @if($account->peran === 'admin')<a href="{{ route('portal.admin') }}" class="admin__nav-link"><span class="material-symbols-rounded">admin_panel_settings</span>Area Admin</a>@endif
            @endif
            <a href="{{ route('portal.profile') }}" class="admin__nav-link {{ request()->routeIs('portal.profile*') ? 'active' : '' }}"><span class="material-symbols-rounded">person</span>Profil, Foto &amp; Email</a>
            <a href="{{ route('portal.settings') }}" class="admin__nav-link {{ request()->routeIs('portal.settings*') ? 'active' : '' }}"><span class="material-symbols-rounded">settings</span>Pengaturan</a>
            <a href="{{ route('portal.password') }}" class="admin__nav-link {{ request()->routeIs('portal.password*') ? 'active' : '' }}"><span class="material-symbols-rounded">key</span>Ganti Password</a>
            <a href="{{ route('home') }}" class="admin__nav-link"><span class="material-symbols-rounded">home</span>Kembali ke Beranda</a>
        </nav>
        <div class="admin__footer" style="display:flex;align-items:center;gap:10px;">
            <span style="width:36px;height:36px;border-radius:50%;overflow:hidden;flex:none;display:inline-flex;align-items:center;justify-content:center;background:linear-gradient(135deg,#166534,#14532D);color:#fff;font-weight:700;">
                @if($account->avatar)
                    <img src="{{ asset(ltrim($account->avatar, '/')) }}" alt="" style="width:100%;height:100%;object-fit:cover;">
                @else
                    {{ mb_strtoupper(mb_substr($account->name ?: '?', 0, 1)) }}
                @endif
            </span>
            <div style="min-width:0;flex:1;">
                <p class="admin__footer-name">{{ $account->name }}</p>
                <p class="admin__footer-email">{{ $account->email }}</p>
                @forelse($accountPrograms as $program)
                    @php
                        $programName = ['offline' => 'Offline', 'online' => 'Online', 'dauroh' => 'Dauroh'][$program->program] ?? ucfirst($program->program);
                        $programStatus = $program->status_pembayaran === 'lunas' ? 'LUNAS' : ($program->status_pembayaran === 'pending' ? 'Pending' : 'Belum');
                    @endphp
                    <span title="{{ $programStatus }}" style="display:inline-block;font-size:10.5px;font-weight:700;padding:2px 8px;border-radius:999px;background:rgba(255,255,255,.08);border:1px solid #94A3B8;color:#fff;white-space:nowrap;margin-top:4px;">{{ $programName }} {{ $program->metode }}</span>
                @empty
                    <p style="margin:4px 0 0;font-size:11px;color:#94A3B8;">Belum ada program</p>
                @endforelse
            </div>
        </div>
        <form method="post" action="{{ route('logout') }}" class="admin__footer-logout">
            @csrf
            <button type="submit" class="admin__nav-link admin__nav-link--danger"><span class="material-symbols-rounded">logout</span>Keluar</button>
        </form>
    </aside>
    <div class="admin__overlay" id="adminOverlay"></div>
    <div class="admin__main">
        <header class="admin__topbar">
            <button type="button" class="admin__hamburger" id="adminHamburger" aria-label="Buka menu" aria-expanded="false">
                <span class="material-symbols-rounded">menu</span>
            </button>
            <h1 class="admin__topbar-title">@yield('title', 'Akun Saya')</h1>
        </header>
        <main class="admin__content">
            @yield('content')
        </main>
    </div>
</div>
<script src="{{ asset('js/account-sidebar.js') }}"></script>
</body>
</html>
