@include('legacy.header')
<section class="page-hero">
    <div class="container">
        <span class="section-label">Akun</span>
        <h1 class="page-hero__title">Pengaturan</h1>
        <p class="page-hero__desc">Kelola informasi akun Anda.</p>
    </div>
</section>

<section class="section" style="padding-top: 40px; padding-bottom: 80px; min-height: 60vh;">
    <div class="container" style="max-width: 560px;">

        <div style="background: var(--surface, #fff); padding: 32px; border-radius: 12px; box-shadow: var(--shadow-sm, 0 4px 6px rgba(0,0,0,0.05)); margin-bottom: 24px;">
            <div style="display: flex; align-items: center; gap: 16px; margin-bottom: 20px; padding-bottom: 20px; border-bottom: 1px solid var(--border, #e2e8f0);">
                <div style="width: 72px; height: 72px; border-radius: 50%; overflow: hidden; flex-shrink: 0;
                            background: linear-gradient(135deg, var(--forest, #166534), var(--forest-dark, #14532D)); color: #fff; font-size: 30px; font-weight: 700;
                            display: flex; align-items: center; justify-content: center;">
                    @if($account->avatar)
                        <img src="/{{ $account->avatar }}" alt="Avatar" style="width: 100%; height: 100%; object-fit: cover;">
                    @else
                        {{ mb_strtoupper(mb_substr($account->name ?: '?', 0, 1)) }}
                    @endif
                </div>
                <div>
                    <div style="overflow-wrap:anywhere;font-size: 18px; font-weight: 700; color: var(--text-dark, #0F172A);">{{ $account->name }}</div>
                    <div style="overflow-wrap:anywhere;font-size: 14px; color: var(--muted, #94A3B8);">{{ $account->email }}</div>
                    @if($account->created_at)
                        <div style="font-size: 13px; color: var(--muted, #94A3B8); margin-top: 4px;">Bergabung sejak {{ $account->created_at->format('d F Y') }}</div>
                    @endif
                </div>
            </div>

            <a href="{{ route('portal.profile') }}" style="display: flex; align-items: center; gap: 12px; padding: 14px 8px; border-radius: 8px; text-decoration: none; color: var(--text-body, #475569); font-weight: 500; transition: background .2s;">
                <span class="material-symbols-rounded" style="color: var(--primary);">person</span>
                <span style="flex: 1;">Profil, Foto & Email</span>
                <span class="material-symbols-rounded" style="color: var(--muted, #94A3B8); font-size: 20px;">chevron_right</span>
            </a>
            @if($account->peran === 'user')
            <a href="{{ config('portal.finance_pilot') ? route('portal.enrollments') : route('portal.student').'#pendaftaran' }}" style="display: flex; align-items: center; gap: 12px; padding: 14px 8px; border-radius: 8px; text-decoration: none; color: var(--text-body, #475569); font-weight: 500; transition: background .2s;">
                <span class="material-symbols-rounded" style="color: var(--primary);">receipt_long</span>
                <span style="flex: 1;">Pendaftaran Saya</span>
                <span class="material-symbols-rounded" style="color: var(--muted, #94A3B8); font-size: 20px;">chevron_right</span>
            </a>
            <a href="{{ route('portal.student') }}" style="display: flex; align-items: center; gap: 12px; padding: 14px 8px; border-radius: 8px; text-decoration: none; color: var(--text-body, #475569); font-weight: 500; transition: background .2s;">
                <span class="material-symbols-rounded" style="color: var(--primary);">menu_book</span>
                <span style="flex: 1;">Mulai Belajar</span>
                <span class="material-symbols-rounded" style="color: var(--muted, #94A3B8); font-size: 20px;">chevron_right</span>
            </a>
            @endif
            <a href="{{ route('portal.password') }}" style="display: flex; align-items: center; gap: 12px; padding: 14px 8px; border-radius: 8px; text-decoration: none; color: var(--text-body, #475569); font-weight: 500; transition: background .2s;">
                <span class="material-symbols-rounded" style="color: var(--primary);">key</span>
                <span style="flex: 1;">Ganti Password</span>
                <span class="material-symbols-rounded" style="color: var(--muted, #94A3B8); font-size: 20px;">chevron_right</span>
            </a>
        </div>

        <div style="background: var(--surface, #fff); padding: 24px 32px; border-radius: 12px; box-shadow: var(--shadow-sm, 0 4px 6px rgba(0,0,0,0.05)); margin-bottom: 24px;">
            <h3 style="margin: 0 0 8px; font-size: 16px; color: var(--text-dark, #0F172A);">Tampilan</h3>
            <p style="margin: 0 0 16px; font-size: 14px; color: var(--muted, #94A3B8);">Pilih mode tampilan: terang, gelap, atau ikuti sistem.</p>
            <div class="theme-seg theme-seg--big" data-stored="{{ $account->theme ?? 'light' }}" data-endpoint="{{ route('portal.settings.theme') }}" data-csrf="{{ csrf_token() }}" role="radiogroup" aria-label="Tema tampilan">
    <button type="button" class="theme-seg__opt" data-theme-opt="light" role="radio" aria-label="Tema terang" title="Terang">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="5"/><path d="M12 1v2M12 21v2M4.22 4.22l1.42 1.42M18.36 18.36l1.42 1.42M1 12h2M21 12h2M4.22 19.78l1.42-1.42M18.36 5.64l1.42-1.42"/></svg>
        Terang
    </button>
    <button type="button" class="theme-seg__opt" data-theme-opt="dark" role="radio" aria-label="Tema gelap" title="Gelap">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
        Gelap
    </button>
    <button type="button" class="theme-seg__opt" data-theme-opt="system" role="radio" aria-label="Ikuti sistem" title="Sistem">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="20" height="14" x="2" y="3" rx="2"/><line x1="8" x2="16" y1="21" y2="21"/><line x1="12" x2="12" y1="17" y2="21"/></svg>
        Sistem
    </button>
</div>

<script>
(function () {
    function effectiveTheme(stored) {
        if (stored === 'system') {
            try { return matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light'; }
            catch (e) { return 'light'; }
        }
        return stored === 'dark' ? 'dark' : 'light';
    }
    function init() {
        var segs = document.querySelectorAll('.theme-seg');
        if (!segs.length) { return; }
        var stored = segs[0].getAttribute('data-stored') || 'light';
        function sync() {
            segs.forEach(function (seg) {
                seg.setAttribute('data-stored', stored);
                seg.querySelectorAll('[data-theme-opt]').forEach(function (b) {
                    var on = b.getAttribute('data-theme-opt') === stored;
                    b.setAttribute('aria-checked', on ? 'true' : 'false');
                    b.classList.toggle('active', on);
                });
            });
        }
        sync();
        segs.forEach(function (seg) {
            seg.querySelectorAll('[data-theme-opt]').forEach(function (b) {
                b.addEventListener('click', function () {
                    var next = b.getAttribute('data-theme-opt');
                    var endpoint = seg.getAttribute('data-endpoint');
                    var fd = new FormData();
                    fd.append('theme', next);
                    fd.append('_token', seg.getAttribute('data-csrf') || '');
                    fetch(endpoint, { method: 'POST', body: fd })
                        .then(function (r) { return r.json(); })
                        .then(function (d) {
                            if (d.success) {
                                stored = d.theme;
                                document.documentElement.setAttribute('data-theme', effectiveTheme(stored));
                                sync();
                            }
                        })
                        .catch(function () { /* tema lama dipertahankan */ });
                });
            });
        });
        try {
            matchMedia('(prefers-color-scheme: dark)').addEventListener('change', function () {
                if (stored === 'system') {
                    document.documentElement.setAttribute('data-theme', effectiveTheme('system'));
                }
            });
        } catch (e) { /* abaikan */ }
    }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
</script>
            <p style="margin: 12px 0 0; font-size: 12.5px; color: var(--muted, #94A3B8);">Sistem mengikuti terang/gelap perangkat secara otomatis.</p>
        </div>

        <div style="background: var(--surface, #fff); padding: 24px 32px; border-radius: 12px; box-shadow: var(--shadow-sm, 0 4px 6px rgba(0,0,0,0.05));">
            <h3 style="margin: 0 0 12px; font-size: 16px; color: var(--text-dark, #0F172A);">Tentang Akun</h3>
            <p style="margin: 0; font-size: 14px; color: #94A3B8; line-height: 1.6;">
                Akun digunakan untuk mengikuti program belajar Al-Mutqon dan menyimpan progres Anda.
                Halaman ini akan diperluas seiring berjalannya fitur (notifikasi, preferensi melanjutkan belajar).
            </p>
        </div>

    </div>
</section>
@include('legacy.footer')
