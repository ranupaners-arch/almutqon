@php
$staff = auth()->user();
$isAdmin = $staff->peran === 'admin';
$isDirector = $staff->peran === 'direktur';
$dashboardRoute = $isAdmin ? 'portal.admin.dashboard' : ($isDirector ? 'portal.director' : 'portal.teacher');
$adminMenu = [
    ['Dashboard', 'portal.admin.dashboard', 'dashboard'],
    ['Artikel', 'portal.admin.articles', 'article'],
    ['Tulis Artikel', 'portal.admin.articles', 'edit_note'],
    ['Data Pengajar', 'portal.admin.staff', 'supervisor_account'],
    ['Data Pendaftar', 'portal.admin.enrollments', 'groups'],
    ['Pembayaran Kursus', 'portal.admin', 'payments'],
    ['Harga & Diskon', 'portal.admin.program', 'sell'],
    ['Data Donasi', 'portal.admin.donations', 'volunteer_activism'],
    ['Agenda Kegiatan', 'portal.admin.agenda', 'calendar_month'],
    ['Tugas Peserta', 'portal.admin.journals', 'menu_book'],
];
$teacherMenu = [
    ['Dashboard', $dashboardRoute, 'dashboard'],
    ['Agenda', 'portal.agenda', 'calendar_month'],
    ['Materi', 'portal.materials', 'folder_open'],
    ['Tugas Masuk', 'portal.tasks', 'assignment'],
    ['Absensi', 'portal.attendance', 'fact_check'],
    ['Rekap Absensi', 'portal.attendance.report', 'bar_chart'],
    ['Perwalian', 'portal.mentoring', 'group'],
    ['RPP Materi', 'portal.plans', 'edit_note'],
];
if ($isDirector) $teacherMenu[] = ['SDM & Kinerja', 'portal.staff-performance', 'supervisor_account'];
$menu = $isAdmin ? $adminMenu : $teacherMenu;
$staffId = $staff->staff_id ?? $staff->id_pengajar ?? '—';
@endphp
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') — {{ $isAdmin ? 'Admin' : 'Pengajar' }} Almutqon</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/favicon.png') }}">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
    @stack('styles')
</head>
<body>
<div class="admin">
    <aside class="admin__sidebar" id="adminSidebar">
        <a class="admin__brand" href="{{ route($dashboardRoute) }}">
            <img src="{{ asset('assets/1.png') }}" alt="Logo" class="admin__brand-img">
            <div><div class="admin__brand-text">AL MUTQON</div>
                <div class="admin__brand-sub">{{ $isAdmin ? 'DASHBOARD' : 'HUMAN RESOURCE' }}</div>
            </div>
        </a>
        <nav class="admin__nav" aria-label="Navigasi staf">
            @foreach($menu as [$label, $routeName, $icon])
                <a href="{{ route($routeName) }}{{ $label === 'Tulis Artikel' ? '#article-form' : '' }}" class="admin__nav-link {{ request()->routeIs($routeName) ? 'active' : '' }}">
                    <span class="material-symbols-rounded" aria-hidden="true">{{ $icon }}</span>{{ $label }}
                </a>
            @endforeach
            <a href="{{ route('portal.profile') }}" class="admin__nav-link {{ request()->routeIs('portal.profile') ? 'active' : '' }}">
                <span class="material-symbols-rounded" aria-hidden="true">person</span>Profil Saya
            </a>
            <a href="{{ route('portal.password') }}" class="admin__nav-link"><span class="material-symbols-rounded">key</span>Ganti Password</a>
            <a href="{{ route('portal.settings') }}" class="admin__nav-link"><span class="material-symbols-rounded">settings</span>Pengaturan</a>
            <a href="{{ route('home') }}" class="admin__nav-link">
                <span class="material-symbols-rounded" aria-hidden="true">language</span>Lihat Situs
            </a>
            <div class="admin__nav-sep"></div>
            <form method="POST" action="{{ route('logout') }}">@csrf
                <button type="submit" class="admin__nav-link admin__nav-link--danger" style="width:100%;border:0;background:none;text-align:left;font:inherit;cursor:pointer">
                    <span class="material-symbols-rounded" aria-hidden="true">logout</span>Keluar
                </button>
            </form>
        </nav>
        <a class="admin__footer" href="{{ route('portal.profile') }}" aria-label="Buka profil akun">
            <span class="admin__footer-name">{{ $staff->name ?? $staff->nama ?? 'Staf' }}</span>
            <span class="admin__footer-email">Staff ID: {{ $staffId }} · {{ $staff->peran }}</span>
        </a>
    </aside>
    <div class="admin__overlay" id="adminOverlay"></div>
    <div class="admin__main">
        <header class="admin__topbar">
            <button class="admin__hamburger" id="adminHamburger" type="button" aria-label="Buka menu">
                <span class="material-symbols-rounded" aria-hidden="true">menu</span>
            </button>
            <h1 class="admin__topbar-title">@yield('title')</h1>
        </header>
        <main class="admin__content">@yield('content')</main>
    </div>
</div>
<script src="{{ asset('js/account-sidebar.js') }}" defer></script>
</body>
</html>
