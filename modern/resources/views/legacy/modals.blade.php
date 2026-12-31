<div class="modal" id="loginModal" aria-hidden="true">
    <div class="modal__overlay" data-close-login></div>
    <div class="modal__content modal__content--auth" role="dialog" aria-modal="true" aria-labelledby="authTitle">
        <button type="button" class="modal__close" data-close-login aria-label="Tutup modal">
            <span class="material-symbols-rounded">close</span>
        </button>
        <div class="auth__logo">
            <img src="{{ asset('assets/1.png') }}" alt="Logo Almutqon" class="logo__img">
            <div class="logo__text">
                <span class="logo__name">ALMUTQON</span>
                <span class="logo__sub">ARABIC LEARNING</span>
            </div>
        </div>
        <div class="modal__header">
            <h2 class="modal__title" id="authTitle">Masuk</h2>
            <p class="modal__subtitle" id="authSubtitle">Gunakan akun Anda untuk melanjutkan belajar.</p>
        </div>
        <form class="auth__form" id="authForm" method="POST" action="{{ route('login') }}" data-login-action="{{ route('login') }}" data-register-action="{{ route('register') }}">
            @csrf
            <div class="auth__input-group" id="authNameGroup" style="display:none;">
                <label for="authName">Nama Lengkap <span class="auth__required">*</span></label>
                <input type="text" id="authName" name="name" placeholder="Nama lengkap Anda" maxlength="100">
            </div>
            <div class="auth__input-group">
                <label for="authEmail">Email <span class="auth__required">*</span></label>
                <input type="text" id="authEmail" name="identity" placeholder="Email / Staff ID / ID Pengajar" maxlength="254" required>
            </div>
            <div class="auth__input-group">
                <label for="authPass">Password <span class="auth__required">*</span></label>
                <input type="password" id="authPass" name="password" placeholder="••••••••" maxlength="72" required>
            </div>
            <div class="auth__input-group" id="authConfirmGroup" style="display:none;">
                <label for="authConfirm">Konfirmasi Password <span class="auth__required">*</span></label>
                <input type="password" id="authConfirm" placeholder="Ulangi password" autocomplete="new-password">
            </div>
            <div class="auth__options" id="authOptions">
                <label class="auth__checkbox">
                    <input type="checkbox" id="authRemember" name="remember">
                    <span>Ingat saya</span>
                </label>
                @if (config('recovery.enabled'))<a href="{{ route('recovery.request') }}" class="auth__link">Lupa password?</a>@endif
            </div>
            <button type="submit" class="btn btn-primary btn-block" id="authSubmitBtn">Masuk</button>
        </form>
        @if (config('integrations.google_oauth.enabled'))<div class="auth__divider">
            <span>atau</span>
        </div>
        <a href="{{ route('auth.google.redirect') }}" class="btn btn-outline btn-block auth__google-btn">
            <svg width="18" height="18" viewBox="0 0 48 48"><path fill="#FFC107" d="M43.611,20.083H42V20H24v8h11.303c-1.649,4.657-6.08,8-11.303,8c-6.627,0-12-5.373-12-12c0-6.627,5.373-12,12-12c3.059,0,5.842,1.154,7.961,3.039l5.657-5.657C34.046,6.053,29.268,4,24,4C12.955,4,4,12.955,4,24c0,11.045,8.955,20,20,20c11.045,0,20-8.955,20-20C44,22.659,43.862,21.35,43.611,20.083z"/><path fill="#FF3D00" d="M6.306,14.691l6.571,4.819C14.655,15.108,18.961,12,24,12c3.059,0,5.842,1.154,7.961,3.039l5.657-5.657C34.046,6.053,29.268,4,24,4C16.318,4,9.656,8.337,6.306,14.691z"/><path fill="#4CAF50" d="M24,44c5.166,0,9.86-1.977,13.409-5.192l-6.19-5.238C29.211,35.091,26.715,36,24,36c-5.202,0-9.619-3.317-11.283-7.946l-6.522,5.025C9.505,39.556,16.227,44,24,44z"/><path fill="#1976D2" d="M43.611,20.083H42V20H24v8h11.303c-0.792,2.237-2.231,4.166-4.087,5.571c0.001-0.001,0.002-0.001,0.003-0.002l6.19,5.238C36.971,39.205,44,34,44,24C44,22.659,43.862,21.35,43.611,20.083z"/></svg>
            Masuk dengan Google
        </a>@endif
        <p class="auth__footer-text" id="authFooterText">Belum punya akun? <a href="#" class="auth__link" id="authToggleBtn">Daftar</a></p>
    </div>
</div>