<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pemulihan akun | Al-Mutqon</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/1.png') }}">
    <link rel="stylesheet" href="{{ asset('css/base.css') }}">
    <link rel="stylesheet" href="{{ asset('css/layout.css') }}">
    <link rel="stylesheet" href="{{ asset('css/components.css') }}">
    <link rel="stylesheet" href="{{ asset('css/pages.css') }}">
    <link rel="stylesheet" href="{{ asset('css/theme.css') }}">
    <style>
        @font-face{font-family:Inter;src:url('/assets/fonts/inter-var.woff2') format('woff2');font-style:normal;font-weight:100 900;font-display:swap}
        @font-face{font-family:'Plus Jakarta Sans';src:url('/assets/fonts/plus-jakarta-sans-var.woff2') format('woff2');font-style:normal;font-weight:100 900;font-display:swap}
        @font-face{font-family:'Material Symbols Rounded';src:url('/assets/fonts/material-symbols-rounded.woff2') format('woff2');font-style:normal;font-weight:100 700;font-display:block}
        .auth-page{min-height:100vh;padding:28px 16px;background:var(--surface);color:var(--text-dark);font-family:var(--font-body)}
        .auth-page__main{width:min(100%,440px);margin:4vh auto}
        .auth-page__card{width:100%;max-width:440px;padding:32px;background:var(--card);border:1px solid var(--border);border-radius:var(--radius-2xl);box-shadow:var(--shadow-xl)}
        .auth-page__back{display:inline-block;margin-bottom:18px}
        .auth__logo .logo__img{width:44px;height:44px;object-fit:contain}
        .auth-page__status,.auth-page__error{padding:12px 14px;margin:0 0 16px;border-radius:var(--radius-md);text-align:left}
        .auth-page__status{background:#ecfdf5;color:#166534}
        .auth-page__error{background:#fef2f2;color:#991b1b}
        @media(max-width:480px){.auth-page__card{padding:24px 20px}}
    </style>
</head>
<body>
<div class="auth-page"><main class="auth-page__main">
<section class="modal__content--auth auth-page__card">
    <a class="auth-page__back auth__link" href="{{ route('home') }}">Kembali ke beranda</a>
    <div class="auth__logo">
        <img src="{{ asset('assets/1.png') }}" alt="Logo Almutqon" class="logo__img">
        <div class="logo__text"><span class="logo__name">ALMUTQON</span><span class="logo__sub">ARABIC LEARNING</span></div>
    </div>
    <div class="modal__header">
        <h1 class="modal__title">Pemulihan akun peserta</h1>
        <p class="modal__subtitle">Untuk akun staf, hubungi pengelola.</p>
    </div>
    @if(session('status'))<p class="auth-page__status" role="status">{{ session('status') }}</p>@endif
    @if($errors->any())<p class="auth-page__error" role="alert">{{ $errors->first() }}</p>@endif
    <form class="auth__form" method="POST" action="{{ route($reset ? 'recovery.reset' : 'recovery.request') }}">
        @csrf
        @if($reset)
            <input type="hidden" name="token" value="{{ $token }}">
            <div class="auth__input-group">
                <label for="password">Password baru <span class="auth__required">*</span></label>
                <input id="password" type="password" name="password" required minlength="6" maxlength="72" autocomplete="new-password">
                <small>Password maksimal 72 byte.</small>
            </div>
            <div class="auth__input-group">
                <label for="password_confirmation">Konfirmasi password <span class="auth__required">*</span></label>
                <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password">
            </div>
            <button type="submit" class="btn btn-primary btn-block">Simpan password</button>
        @else
            <div class="auth__input-group">
                <label for="email">Email peserta <span class="auth__required">*</span></label>
                <input id="email" type="email" name="email" required maxlength="150" autocomplete="email" value="{{ old('email') }}">
            </div>
            <button type="submit" class="btn btn-primary btn-block">Kirim tautan</button>
        @endif
    </form>
    <p class="auth__footer-text"><a class="auth__link" href="{{ route('login') }}">Kembali ke halaman masuk</a></p>
</section></main></div>
</body>
</html>
