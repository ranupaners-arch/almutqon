@include('legacy.header')
<section class="page-hero">
    <div class="container">
        <span class="section-label">Akun</span>
        <h1 class="page-hero__title">Profil Saya</h1>
        <p class="page-hero__desc">Perbarui nama dan foto profil Anda.</p>
    </div>
</section>

<section class="section" style="padding-top:40px;padding-bottom:80px;min-height:60vh;">
    <div class="container" style="max-width:520px;">
        @if(session('success'))<div role="status" style="padding:16px;border-radius:8px;margin-bottom:24px;background:#dcfce7;color:#166534;border-left:4px solid #22c55e;">{{ session('success') }}</div>@endif
        @if($errors->any())<div role="alert" style="padding:16px;border-radius:8px;margin-bottom:24px;background:#fee2e2;color:#991b1b;border-left:4px solid #ef4444;">{{ $errors->first() }}</div>@endif

        <form method="post" action="{{ route('portal.profile.update') }}" enctype="multipart/form-data" style="background:var(--surface,#fff);padding:32px;border-radius:12px;box-shadow:var(--shadow-sm,0 4px 6px rgba(0,0,0,.05));">
            @csrf
            <div style="display:flex;flex-direction:column;align-items:center;margin-bottom:24px;">
                <div id="avatarPreview" style="width:96px;height:96px;border-radius:50%;overflow:hidden;background:linear-gradient(135deg,var(--forest,#166534),var(--forest-dark,#14532D));color:#fff;font-size:40px;font-weight:700;display:flex;align-items:center;justify-content:center;margin-bottom:12px;">
                    @if($account->avatar)
                        <img src="{{ asset(ltrim($account->avatar, '/')) }}" alt="Avatar" style="width:100%;height:100%;object-fit:cover;">
                    @else
                        {{ mb_strtoupper(mb_substr($account->name ?: '?', 0, 1)) }}
                    @endif
                </div>
                <label for="avatar" style="font-size:14px;color:var(--primary);font-weight:600;cursor:pointer;">Ubah Foto Profil</label>
            </div>
            <div style="margin-bottom:20px;">
                <label for="avatar" style="display:block;font-weight:600;margin-bottom:8px;color:var(--text-body,#475569);">Foto Profil</label>
                <input type="file" id="avatar" name="avatar" accept="image/jpeg,image/png,image/webp" style="width:100%;padding:10px;border:2px dashed var(--border,#cbd5e1);border-radius:8px;background:var(--background,#f8fafc);">
                <p style="font-size:13px;color:var(--muted,#94a3b8);margin-top:6px;">JPG, PNG, atau WebP. Maksimal 1 MB.</p>
            </div>
            <div style="margin-bottom:24px;">
                <label for="name" style="display:block;font-weight:600;margin-bottom:8px;color:var(--text-body,#475569);">Nama Lengkap</label>
                <input type="text" id="name" name="name" required maxlength="255" value="{{ old('name', $account->name) }}" style="width:100%;padding:12px 16px;border:1px solid var(--border,#cbd5e1);border-radius:8px;font-size:16px;background:var(--background);color:var(--text-dark);box-sizing:border-box;">
            </div>
            <button type="submit" class="btn btn-primary" style="padding:14px 32px;font-size:16px;border:none;cursor:pointer;border-radius:8px;">Simpan Profil</button>
        </form>

        <form method="post" action="{{ route('portal.profile.email') }}" autocomplete="off" style="margin-top:20px;background:var(--surface,#fff);padding:32px;border-radius:12px;box-shadow:var(--shadow-sm,0 4px 6px rgba(0,0,0,.05));">
            @csrf
            <h2 style="font-size:20px;margin:0 0 6px;">Email Akun</h2>
            <p style="font-size:13px;color:var(--muted,#94a3b8);margin:0 0 20px;">Email digunakan untuk login dan pemulihan akun.</p>
            <label for="email-akun" style="display:block;font-weight:600;margin-bottom:8px;color:var(--text-body,#475569);">Email Baru</label>
            <input type="email" id="email-akun" name="email" value="{{ old('email', $account->email) }}" maxlength="150" required style="width:100%;padding:12px 16px;border:1px solid var(--border,#cbd5e1);border-radius:8px;font-size:16px;background:var(--background);color:var(--text-dark);box-sizing:border-box;">
            <label for="password-email" style="display:block;font-weight:600;margin:16px 0 8px;color:var(--text-body,#475569);">Password Saat Ini</label>
            <input type="password" id="password-email" name="password_saat_ini" autocomplete="current-password" style="width:100%;padding:12px 16px;border:1px solid var(--border,#cbd5e1);border-radius:8px;font-size:16px;background:var(--background);color:var(--text-dark);box-sizing:border-box;">
            <p style="font-size:13px;color:var(--muted,#94a3b8);margin:6px 0 18px;">Wajib untuk akun dengan password. Akun Google dapat mengosongkannya.</p>
            <button type="submit" class="btn btn-primary" style="padding:14px 32px;font-size:16px;border:none;cursor:pointer;border-radius:8px;">Simpan Email</button>
        </form>

        @if($account->peran === 'user' && config('integrations.google_oauth.enabled'))
            <section style="margin-top:20px;background:var(--surface,#fff);padding:32px;border-radius:12px;box-shadow:var(--shadow-sm,0 4px 6px rgba(0,0,0,.05));">
                <h2 style="font-size:20px;margin:0 0 12px;">Hubungkan Google</h2>
                @if($account->google_id)
                    <p role="status">Akun Google sudah terhubung.</p>
                @elseif($googleLinkReady)
                    <p>Password akun lama sudah diverifikasi. Gunakan tombol ini untuk memulai penautan Google.</p>
                    <form method="post" action="{{ route('portal.google.link.start') }}">@csrf<button type="submit" class="btn btn-primary">Hubungkan Google</button></form>
                @else
                    <p>Masuk dengan akun lama, masukkan password saat ini, lalu pilih Hubungkan Google. Jika lupa password, selesaikan pemulihan akun terlebih dahulu.</p>
                    <form method="post" action="{{ route('portal.google.link.confirm') }}" autocomplete="off">
                        @csrf
                        <label for="google_link_password">Password akun lama</label><br>
                        <input id="google_link_password" type="password" name="password" autocomplete="current-password" required>
                        <button type="submit" class="btn btn-primary">Verifikasi password</button>
                    </form>
                @endif
            </section>
        @endif
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const input = document.getElementById('avatar');
    const preview = document.getElementById('avatarPreview');
    if (!input || !preview) return;
    input.addEventListener('change', function () {
        const file = input.files && input.files[0];
        if (!file || !/^image\/(jpeg|png|webp)$/.test(file.type)) return;
        const reader = new FileReader();
        reader.onload = function (event) {
            const image = document.createElement('img');
            image.src = event.target.result;
            image.alt = 'Preview';
            image.style.cssText = 'width:100%;height:100%;object-fit:cover';
            preview.replaceChildren(image);
        };
        reader.readAsDataURL(file);
    });
});
</script>
@include('legacy.footer')
