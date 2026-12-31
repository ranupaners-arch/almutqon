@include('legacy.header')
<section class="page-hero">
    <div class="container">
        <span class="section-label">Akun</span>
        <h1 class="page-hero__title">Ganti Password</h1>
        <p class="page-hero__desc">Perbarui password akun Anda agar tetap aman.</p>
    </div>
</section>

<section class="section" style="padding-top: 40px; padding-bottom: 80px; min-height: 60vh;">
    <div class="container" style="max-width: 480px;">

        @if(session('success'))<p role="status" style="padding:16px;background:#dcfce7;color:#166534">{{ session('success') }}</p>@endif
        @if($errors->any())<p role="alert" style="padding:16px;background:#fee2e2;color:#991b1b">{{ $errors->first() }}</p>@endif

        <form method="POST" action="{{ route('portal.password.update') }}"
              style="background: var(--surface, #fff); padding: 32px; border-radius: 12px; box-shadow: var(--shadow-sm, 0 4px 6px rgba(0,0,0,0.05));">
            @csrf
            @if($isStaff || $hasPassword)
            <div style="margin-bottom: 20px;">
                <label for="password_lama" style="display: block; font-weight: 600; margin-bottom: 8px; color: var(--text-body, #475569);">Password Lama</label>
                <input type="password" id="password_lama" name="password_lama" required autocomplete="current-password"
                       style="width: 100%; padding: 12px 16px; border: 1px solid var(--border, #cbd5e1); border-radius: 8px; font-size: 16px; background: var(--background); color: var(--text-dark); box-sizing: border-box;">
            </div>
            @else
            <div style="padding: 14px 16px; border-radius: 8px; margin-bottom: 20px; font-size: 14px; background: #f0f9ff; color: #075985; border: 1px solid #bae6fd;">
                Akun ini dibuat via Google dan belum punya password. Buat password sekarang agar bisa masuk lewat email/password juga.
            </div>
            @endif
            <div style="margin-bottom: 20px;">
                <label for="password_baru" style="display: block; font-weight: 600; margin-bottom: 8px; color: var(--text-body, #475569);">Password Baru</label>
                <input type="password" id="password_baru" name="password_baru" required minlength="{{ $isStaff ? 8 : 6 }}" autocomplete="new-password"
                       style="width: 100%; padding: 12px 16px; border: 1px solid var(--border, #cbd5e1); border-radius: 8px; font-size: 16px; background: var(--background); color: var(--text-dark); box-sizing: border-box;">
                <p style="font-size: 13px; color: var(--muted, #94a3b8); margin-top: 6px;">{{ $isStaff ? 'Minimal 8 karakter, huruf dan angka.' : 'Minimal 6 karakter.' }}</p>
            </div>
            <div style="margin-bottom: 24px;">
                <label for="konfirmasi_password" style="display: block; font-weight: 600; margin-bottom: 8px; color: var(--text-body, #475569);">Konfirmasi Password Baru</label>
                <input type="password" id="konfirmasi_password" name="{{ $isStaff ? 'password_konfirmasi' : 'konfirmasi_password' }}" required autocomplete="new-password"
                       style="width: 100%; padding: 12px 16px; border: 1px solid var(--border, #cbd5e1); border-radius: 8px; font-size: 16px; background: var(--background); color: var(--text-dark); box-sizing: border-box;">
            </div>
            <button type="submit" class="btn btn-primary"
                    style="padding: 14px 32px; font-size: 16px; border: none; cursor: pointer; border-radius: 8px;">Simpan Password</button>
        </form>

    </div>
</section>
@include('legacy.footer')
