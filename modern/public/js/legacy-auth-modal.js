document.addEventListener('DOMContentLoaded', () => {
    const modal = document.getElementById('loginModal');
    const form = document.getElementById('authForm');
    if (!modal || !form) return;

    const title = document.getElementById('authTitle');
    const subtitle = document.getElementById('authSubtitle');
    const nameGroup = document.getElementById('authNameGroup');
    const email = document.getElementById('authEmail');
    const password = document.getElementById('authPass');
    const confirmGroup = document.getElementById('authConfirmGroup');
    const confirm = document.getElementById('authConfirm');
    const options = document.getElementById('authOptions');
    const submit = document.getElementById('authSubmitBtn');
    const footer = document.getElementById('authFooterText');
    let registering = false;

    function setMode(isRegister) {
        registering = isRegister;
        title.textContent = isRegister ? 'Daftar' : 'Masuk';
        subtitle.textContent = isRegister
            ? 'Buat akun baru untuk mulai belajar.'
            : 'Gunakan akun Anda untuk melanjutkan belajar.';
        submit.textContent = isRegister ? 'Daftar' : 'Masuk';
        form.action = isRegister ? form.dataset.registerAction : form.dataset.loginAction;

        nameGroup.hidden = !isRegister;
        nameGroup.style.display = isRegister ? 'block' : 'none';
        document.getElementById('authName').required = isRegister;
        email.type = isRegister ? 'email' : 'text';
        email.name = isRegister ? 'email' : 'identity';
        email.maxLength = isRegister ? 150 : 254;
        email.placeholder = isRegister ? 'nama@email.com' : 'Email / Staff ID / ID Pengajar';
        confirmGroup.hidden = !isRegister;
        confirmGroup.style.display = isRegister ? 'block' : 'none';
        confirm.required = isRegister;
        options.hidden = isRegister;
        options.style.display = isRegister ? 'none' : 'flex';

        footer.innerHTML = isRegister
            ? 'Sudah punya akun? <a href="#" class="auth__link" id="authToggleBtn">Masuk</a>'
            : 'Belum punya akun? <a href="#" class="auth__link" id="authToggleBtn">Daftar</a>';
        document.getElementById('authToggleBtn').addEventListener('click', event => {
            event.preventDefault();
            setMode(!registering);
        });
    }

    function open(isRegister) {
        setMode(isRegister);
        modal.classList.add('active');
        modal.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
        (isRegister ? document.getElementById('authName') : email).focus();
    }

    function close() {
        modal.classList.remove('active');
        modal.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
    }

    document.getElementById('navLoginBtn')?.addEventListener('click', event => {
        event.preventDefault();
        window.closeMobileMenu?.();
        open(false);
    });
    document.getElementById('mobileLoginBtn')?.addEventListener('click', event => {
        event.preventDefault();
        window.closeMobileMenu?.();
        open(false);
    });
    document.getElementById('heroRegisterBtn')?.addEventListener('click', event => {
        event.preventDefault();
        window.closeMobileMenu?.();
        open(false);
    });
    document.querySelectorAll('[data-close-login], [data-cancel-auth], [data-auth-back]')
        .forEach(button => button.addEventListener('click', close));
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && modal.classList.contains('active')) close();
    });

    form.addEventListener('submit', event => {
        if (!registering) return;
        if (password.value !== confirm.value) {
            event.preventDefault();
            confirm.setCustomValidity('Password dan konfirmasi tidak cocok.');
            confirm.reportValidity();
            confirm.addEventListener('input', () => confirm.setCustomValidity(''), {once: true});
        }
    });

    setMode(false);
});

document.addEventListener('DOMContentLoaded', () => {
    const donate = document.querySelector('[data-donate]');
    const status = document.getElementById('donationStatus');
    donate?.addEventListener('click', event => {
        event.preventDefault();
        event.stopImmediatePropagation();
        if (donate.dataset.financeEnabled === '1') {
            window.location.assign('/donasi');
        } else if (status) {
            status.textContent = 'Donasi belum tersedia saat ini.';
        }
    });

    const newsletter = document.getElementById('newsletterForm');
    newsletter?.addEventListener('submit', event => {
        event.preventDefault();
        const message = document.getElementById('newsletterMessage');
        if (message) message.textContent = 'Pendaftaran newsletter belum tersedia saat ini.';
    });
});
        /* ============ NAV ACCOUNT DROPDOWN ============ */
        const accountBtn = document.getElementById('navAccountBtn');
        const accountMenu = document.getElementById('navAccountMenu');

        const setAccountMenu = (open) => {
            if (!accountBtn || !accountMenu) return;
            accountBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
            accountMenu.setAttribute('aria-hidden', open ? 'false' : 'true');
            accountMenu.classList.toggle('active', open);
        };

        if (accountBtn) {
            accountBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                setAccountMenu(!accountMenu.classList.contains('active'));
            });
        }

        document.addEventListener('click', (e) => {
            if (accountMenu && accountMenu.classList.contains('active') && !e.target.closest('.nav-account')) {
                setAccountMenu(false);
            }
        });

