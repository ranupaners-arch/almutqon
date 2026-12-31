<!DOCTYPE html>
<html lang="id" data-theme="{{ auth()->check() && in_array(auth()->user()->theme, ['light','dark','system'], true) ? auth()->user()->theme : 'light' }}">
<head>
    <script src="{{ asset('js/theme-preference.js') }}"></script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    @php
    $routeName = request()->route()?->getName();
    $program = (string) request()->route('program', '');
    $pageMeta = match (true) {
        in_array($routeName, ['about', 'legacy.about'], true) =>
            ['Mengenal Lebih Dekat Al-Mutqon', 'Lebih dari sekadar kursus bahasa, kami adalah mitra perjalanan Anda dalam membuka cakrawala ilmu dan membangun karakter.'],
        in_array($routeName, ['program.show', 'legacy.program.show'], true) => match ($program) {
            'offline' => ['Al-Mutqon Offline', 'Belajar bahasa Arab secara tatap muka dengan pengalaman pembelajaran yang lebih interaktif, intensif, dan personal.'],
            'online' => ['Al-Mutqon Online', 'Belajar bahasa Arab dari mana saja, kapan saja. Fleksibel, interaktif, dan tetap terarah meski secara daring.'],
            'dauroh' => ['Dauroh Umum', 'Program pembelajaran intensif dengan tema spesifik dan periode tertentu. Cocok untuk pendalaman materi dalam waktu singkat.'],
            default => ['Al-Mutqon Arabic Learning — Menyalakan Cahaya Ilmu, Membangun Masa Depan', 'Al-Mutqon hadir untuk membuka akses pendidikan, memperluas kesempatan belajar, dan membantu generasi muda tumbuh dengan ilmu, karakter, dan masa depan yang lebih baik.'],
        },
        in_array($routeName, ['info.faq', 'legacy.info.faq'], true) =>
            ['Pertanyaan Umum (FAQ)', 'Jawaban atas hal yang paling sering ditanyakan seputar program dan pembayaran.'],
        in_array($routeName, ['info.privacy', 'legacy.info.privacy'], true) =>
            ['Kebijakan Privasi', 'Terakhir diperbarui: September 2026.'],
        in_array($routeName, ['info.terms', 'legacy.info.terms'], true) =>
            ['Syarat & Ketentuan', 'Terakhir diperbarui: September 2026.'],
        in_array($routeName, ['articles.index', 'legacy.articles.index'], true) =>
            ['Catatan Perjalanan Almutqon', 'Dari sebuah gagasan kecil, menuju langkah yang lebih besar.'],
        in_array($routeName, ['articles.show', 'legacy.articles.show'], true) =>
            [(string) ($article->judul ?? 'Artikel'), \Illuminate\Support\Str::limit(trim(strip_tags((string) ($article->konten ?? ''))), 160)],
        default =>
            ['Al-Mutqon Arabic Learning — Menyalakan Cahaya Ilmu, Membangun Masa Depan', 'Al-Mutqon hadir untuk membuka akses pendidikan, memperluas kesempatan belajar, dan membantu generasi muda tumbuh dengan ilmu, karakter, dan masa depan yang lebih baik.'],
    };
    $pageTitle = $pageMeta[0];
    $pageDescription = $pageMeta[1];
@endphp
<title>{{ $pageTitle }}</title>
    <meta name="description" content="{{ $pageDescription }}">
    <meta name="author" content="Al-Mutqon Arabic Learning">
    
    <!-- Open Graph -->
    <meta property="og:type" content="website">
    <meta property="og:title" content="{{ $pageTitle }}">
    <meta property="og:description" content="{{ $pageDescription }}">
    
    <!-- Favicon & Fonts -->
    <link rel="icon" type="image/png" href="/assets/favicon.png?v=20260919a">
    <link rel="shortcut icon" href="/assets/favicon.ico?v=20260919a">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    
    <!-- Styles (refactored: base → layout → components → pages → theme) -->
    <link rel="stylesheet" href="/css/base.css?v=20260918a">
    <link rel="stylesheet" href="/css/layout.css?v=20260918a">
    <link rel="stylesheet" href="/css/components.css?v=20260918a">
    <link rel="stylesheet" href="/css/pages.css?v=20260918a">
    <link rel="stylesheet" href="/css/theme.css?v=20260918a">
    @livewireStyles
<style>
@font-face{font-family:Inter;src:url('/assets/fonts/inter-var.woff2') format('woff2');font-style:normal;font-weight:100 900;font-display:swap}
@font-face{font-family:'Plus Jakarta Sans';src:url('/assets/fonts/plus-jakarta-sans-var.woff2') format('woff2');font-style:normal;font-weight:100 900;font-display:swap}
@font-face{font-family:'Material Symbols Rounded';src:url('/assets/fonts/material-symbols-rounded.woff2') format('woff2');font-style:normal;font-weight:100 700;font-display:block}
</style>
<style>
.material-symbols-rounded {
  font-family: 'Material Symbols Rounded';
  font-weight: normal;
  font-style: normal;
  font-size: 24px;
  line-height: 1;
  display: inline-block;
  white-space: nowrap;
  word-wrap: normal;
  direction: ltr;
  font-feature-settings: 'liga';
  -webkit-font-feature-settings: 'liga';
  -webkit-font-smoothing: antialiased;
}
</style>
<link rel="canonical" href="{{ request()->routeIs('legacy.articles.show') ? route('legacy.articles.show', ['id' => request()->query('id', 1)]) : (request()->routeIs('articles.show') ? route('articles.show', ['id' => request()->route('id')]) : url()->current()) }}">
</head>
<body>

<!-- =================== NAVBAR =================== -->

<header class="navbar" id="navbar">
    <div class="container navbar__inner">
        <a href="#beranda" class="logo" aria-label="Al-Mutqon Foundation - Beranda">
            <img src="/assets/1.png" alt="Logo Almutqon" class="logo__img">
            <span class="logo__text">
                <span class="logo__name">AL MUTQON</span>
                <span class="logo__sub">ARABIC LEARNING</span>
            </span>
        </a>
        <nav class="nav" id="nav" aria-label="Navigasi utama">
            <ul class="nav__list">
                
                <li><a href="/#beranda" class="nav__link">Beranda</a></li>
                <li><a href="/#tentang" class="nav__link ">Tentang</a></li>
                <li><a href="/#program" class="nav__link ">Program</a></li>
                <li><a href="/#kurikulum" class="nav__link ">Kurikulum</a></li>
                <li><a href="/#testimoni" class="nav__link">Testimoni</a></li>
                <li><a href="/#donasi" class="nav__link">Donasi</a></li>
                <li><a href="/#artikel" class="nav__link  {{ request()->routeIs('articles.index', 'legacy.articles.index', 'articles.show', 'legacy.articles.show') ? 'active' : '' }}">Artikel</a></li>
                <li><a href="/#kontak" class="nav__link">Kontak</a></li>
            </ul>
        </nav>
        <div class="navbar__actions">
            @guest<button class="btn btn-primary btn-sm" id="navLoginBtn">Daftar/Masuk</button>@endguest

            <!-- ACCOUNT DROPDOWN (tampil saat sudah login) -->
            @auth<div class="nav-account" id="navAccount">
                <button class="nav-account__trigger" id="navAccountBtn" aria-haspopup="true" aria-expanded="false">
                    <span class="nav-account__avatar" id="navAvatar">{{ mb_strtoupper(mb_substr((string) (auth()->user()->nama ?? auth()->user()->name ?? 'A'), 0, 1)) }}</span>
                    <span class="nav-account__name" id="navName">{{ auth()->user()->name }}</span>
                    <span class="material-symbols-rounded nav-account__caret">expand_more</span>
                </button>
                <div class="nav-account__menu" id="navAccountMenu" aria-hidden="true">
                    <div class="nav-account__head">
                        <span class="nav-account__avatar nav-account__avatar--lg" id="navAvatarLg">{{ mb_strtoupper(mb_substr((string) (auth()->user()->nama ?? auth()->user()->name ?? 'A'), 0, 1)) }}</span>
                        <div class="nav-account__email" id="navEmail">{{ auth()->user()->email }}</div>
                    </div>
                    <a class="nav-account__item" href="{{ route('portal.profile') }}"><span class="material-symbols-rounded">person</span>Profil Saya</a>
                    <a class="nav-account__item" href="{{ config('portal.finance_pilot') ? route('portal.enrollments') : route('portal.student') . '#pendaftaran' }}"><span class="material-symbols-rounded">receipt_long</span>Pendaftaran Saya</a>
                    <a class="nav-account__item" href="{{ route('portal.student') }}"><span class="material-symbols-rounded">menu_book</span>Mulai Belajar</a>
                    <a class="nav-account__item" href="{{ route('portal.password') }}"><span class="material-symbols-rounded">key</span>Ganti Password</a>
                    <a class="nav-account__item" href="{{ route('portal.settings') }}"><span class="material-symbols-rounded">settings</span>Pengaturan</a>
                    <hr class="nav-account__sep">
                    <form method="POST" action="{{ route('logout') }}">@csrf<button class="nav-account__item nav-account__item--danger" id="navLogoutBtn" type="submit"><span class="material-symbols-rounded">logout</span>Keluar</button></form>
                </div>
            </div>@endauth

            <button class="hamburger" id="hamburger" aria-label="Buka menu" aria-expanded="false" aria-controls="mobileMenu">
                <span></span><span></span><span></span>
            </button>
        </div>
    </div>
</header>

<!-- =================== MOBILE MENU =================== -->
<div class="mobile-menu__overlay" id="mobileOverlay"></div>
<aside class="mobile-menu" id="mobileMenu" aria-hidden="true">
    <button class="mobile-menu__close" id="mobileClose" aria-label="Tutup menu">
        <span class="material-symbols-rounded">close</span>
    </button>
    <ul class="mobile-menu__list">
        
        <li><a href="/#beranda" class="mobile-menu__link">Beranda</a></li>
        <li><a href="/#tentang" class="mobile-menu__link ">Tentang</a></li>
        <li><a href="/#program" class="mobile-menu__link ">Program</a></li>
        <li><a href="/#kurikulum" class="mobile-menu__link ">Kurikulum</a></li>
        <li><a href="/#testimoni" class="mobile-menu__link">Testimoni</a></li>
        <li><a href="/#donasi" class="mobile-menu__link">Donasi</a></li>
        <li><a href="/#artikel" class="mobile-menu__link  {{ request()->routeIs('articles.index', 'legacy.articles.index', 'articles.show', 'legacy.articles.show') ? 'active' : '' }}">Artikel</a></li>
        <li><a href="/#kontak" class="mobile-menu__link">Kontak</a></li>
    </ul>
    @auth<div class="mobile-menu__account" id="mobileAccount">
        <div class="mobile-menu__account-row">
            <span class="nav-account__avatar" id="mobileAvatar">{{ mb_strtoupper(mb_substr((string) (auth()->user()->nama ?? auth()->user()->name ?? 'A'), 0, 1)) }}</span>
            <div class="mobile-menu__account-meta">
                <div class="mobile-menu__account-name" id="mobileAccountName">{{ auth()->user()->name }}</div>
                <div class="mobile-menu__account-email" id="mobileAccountEmail">{{ auth()->user()->email }}</div>
            </div>
        </div>
        <a class="btn btn-outline btn-block" href="{{ config('portal.finance_pilot') ? route('portal.enrollments') : route('portal.student') . '#pendaftaran' }}" style="text-decoration: none; margin-bottom: 10px; text-align: center;">Pendaftaran Saya</a>
        <a class="btn btn-outline btn-block" href="{{ route('portal.student') }}" style="text-decoration: none; margin-bottom: 10px; text-align: center;">Mulai Belajar</a>
        @foreach(['profile' => 'Profil Saya', 'password' => 'Ganti Password', 'settings' => 'Pengaturan'] as $page => $label)
            <a class="btn btn-outline btn-block" href="{{ route('portal.'.$page) }}" style="margin-bottom:10px">{{ $label }}</a>
        @endforeach
        <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn btn-outline btn-block" id="mobileLogoutBtn" type="submit">Keluar</button></form>
    </div>@endauth
    @guest<button class="btn btn-primary btn-block" id="mobileLoginBtn">Daftar/Masuk</button>@endguest
</aside>

<main>
