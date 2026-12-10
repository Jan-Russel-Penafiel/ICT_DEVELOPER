<?= $this->extend('layouts/base') ?>

<?= $this->section('content') ?>
<style>
    main.wrap{width:100%;margin:0}
    body{background:#ffffff}

    /* Brand background pattern using emerald palette */
    .login-page{
        min-height:calc(100vh - 50px);
        min-height:calc(100dvh - 50px);
        display:grid;
        place-items:center;
        padding:28px 16px;
        background:
            radial-gradient(ellipse 80% 50% at 50% -10%, rgba(16,185,129,.08) 0%, transparent 70%),
            radial-gradient(ellipse 60% 40% at 100% 100%, rgba(5,150,105,.06) 0%, transparent 60%),
            radial-gradient(ellipse 50% 30% at 0% 0%, rgba(10,159,84,.05) 0%, transparent 50%),
            linear-gradient(160deg,#ecfdf5 0%,#ffffff 55%,#d1fae5 100%);
        position:relative;
        overflow:hidden;
    }
    .login-page::before{
        content:"";
        position:absolute;
        inset:0;
        background-image:
            url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cpath d='M30 0L60 30L30 60L0 30Z' fill='none' stroke='%2310b981' stroke-width='0.5' opacity='0.04'/%3E%3C/svg%3E");
        background-size:60px 60px;
        pointer-events:none;
    }

    .login-card{
        width:min(430px,100%);
        padding:32px 36px;
        border-radius:20px;
        background:#ffffff;
        border:1px solid #d1fae5;
        box-shadow:
            0 24px 60px rgba(6,78,59,.12),
            0 8px 24px rgba(6,78,59,.08),
            inset 0 1px 0 rgba(255,255,255,.8);
        animation:cardEntrance .55s cubic-bezier(.16,1,.3,1) forwards;
        opacity:0;
        transform:translateY(16px) scale(.98);
    }
    @keyframes cardEntrance{
        to{opacity:1;transform:translateY(0) scale(1)}
    }

    .login-logo{
        display:grid;
        place-items:center;
        margin:0 auto 16px;
        width:64px;
        height:64px;
        border-radius:16px;
        background:linear-gradient(135deg,#ecfdf5,#d1fae5);
        border:1px solid #a7f3d0;
    }
    .login-logo img{width:52px;height:52px;object-fit:contain}

    .login-card h1{
        margin:0 0 6px;
        text-align:center;
        font-size:26px;
        font-weight:800;
        letter-spacing:-.02em;
        color:#064e3b;
    }
    .login-sub{
        margin:0 0 28px;
        text-align:center;
        color:#52635a;
        font-size:14px;
        line-height:1.5;
    }

    .login-card form{display:grid;gap:16px}

    /* Form field wrapper */
    .field{display:grid;gap:6px}
    .field-label{
        font-size:12px;
        font-weight:700;
        letter-spacing:.05em;
        text-transform:uppercase;
        color:#065f46;
    }

    /* Input wrapper with password toggle */
    .input-wrapper{position:relative;display:flex;align-items:center}
    .input-wrapper input{
        width:100%;
        min-height:48px;
        padding:12px 14px;
        padding-right:48px;
        border:1.5px solid #738478;
        border-radius:12px;
        font-size:14px;
        color:#12261c;
        background:#f9fefb;
        transition:border-color .18s ease,box-shadow .18s ease,background .18s ease;
    }
    .input-wrapper input::placeholder{color:#607069}
    .input-wrapper input:hover{border-color:#047857}
    .input-wrapper input:focus{
        outline:0;
        border-color:#047857;
        background:#fff;
        box-shadow:0 0 0 4px rgba(16,185,129,.15);
    }
    .input-wrapper input:invalid:not(:placeholder-shown){border-color:#b42318;background:#fef2f2}
    .input-wrapper input:valid:not(:placeholder-shown){border-color:#047857}

    .toggle-password{
        position:absolute;
        right:12px;
        top:50%;
        transform:translateY(-50%);
        display:flex;
        align-items:center;
        justify-content:center;
        width:24px;
        height:24px;
        padding:0;
        border:0;
        background:transparent;
        color:#52635a;
        cursor:pointer;
        border-radius:6px;
        transition:color .15s ease,background .15s ease;
    }
    .toggle-password:hover{color:#065f46;background:#ecfdf5}
    .toggle-password:focus-visible{outline:3px solid #123c2b;outline-offset:2px}
    .toggle-password svg{width:20px;height:20px}

    /* Remember me & forgot password row */
    .form-options{
        display:flex;
        align-items:center;
        justify-content:space-between;
        gap:12px;
        margin-top:-4px;
    }
    .remember-me{
        display:flex;
        align-items:center;
        gap:8px;
        font-size:13px;
        color:#3a5a4a;
        cursor:pointer;
    }
    .remember-me input{
        width:18px;
        height:18px;
        accent-color:#047857;
        cursor:pointer;
    }
    .remember-me span{user-select:none}
    .forgot-password{
        font-size:13px;
        font-weight:600;
        color:#056237;
        text-decoration:none;
        transition:color .15s ease;
    }
    .forgot-password:hover{color:#034d2c;text-decoration:underline}

    /* Submit button */
    .submit-btn{
        min-height:50px;
        border:0;
        border-radius:12px;
        background:linear-gradient(135deg,#047857,#056237);
        color:#fff;
        font-size:15px;
        font-weight:800;
        letter-spacing:.02em;
        cursor:pointer;
        box-shadow:0 12px 26px rgba(5,150,105,.35);
        transition:transform .18s ease,box-shadow .18s ease,filter .18s ease;
        margin-top:4px;
    }
    .submit-btn:hover{
        transform:translateY(-2px);
        box-shadow:0 16px 32px rgba(5,150,105,.45);
    }
    .submit-btn:active{transform:translateY(0);box-shadow:0 8px 20px rgba(5,150,105,.35)}
    .submit-btn:focus-visible{outline:3px solid #fff;outline-offset:3px}
    .submit-btn:disabled{
        opacity:.7;
        cursor:not-allowed;
        transform:none;
        box-shadow:0 12px 26px rgba(5,150,105,.25);
    }

    .login-divider{
        display:flex;
        align-items:center;
        gap:12px;
        margin:20px 0;
        color:#607069;
        font-size:12px;
    }
    .login-divider::before,.login-divider::after{
        content:"";
        flex:1;
        height:1px;
        background:#e2eee7;
    }
    .google-signin{
        display:flex;
        align-items:center;
        justify-content:center;
        gap:10px;
        min-height:48px;
        border:1px solid #738478;
        border-radius:12px;
        color:#26352d;
        background:#fff;
        font-size:14px;
        font-weight:700;
        text-decoration:none;
        transition:background .18s ease,border-color .18s ease,box-shadow .18s ease;
    }
    .google-signin:hover{
        background:#f9fefb;
        border-color:#047857;
        box-shadow:0 4px 12px rgba(6,78,59,.08);
    }
    .google-signin:focus-visible{
        outline:3px solid #123c2b;
        outline-offset:3px;
    }
    .google-signin svg{width:20px;height:20px;flex:none}

    /* Loading state */
    .submit-btn .btn-text{display:inline}
    .submit-btn .btn-loader{display:none}
    .submit-btn.loading .btn-text{display:none}
    .submit-btn.loading .btn-loader{display:inline-block}
    .spinner{
        width:20px;height:20px;
        border:2.5px solid rgba(255,255,255,.3);
        border-top-color:#fff;
        border-radius:50%;
        animation:spin .7s linear infinite;
    }
    @keyframes spin{to{transform:rotate(360deg)}}

    /* Error message */
    .form-error{
        display:none;
        padding:12px 14px;
        border-radius:10px;
        background:#fff2f1;
        border:1px solid #f3c2be;
        color:#7a271a;
        font-size:13px;
        animation:shakeIn .3s ease;
    }
    .form-error:not(:empty){display:block}
    @keyframes shakeIn{
        0%,100%{transform:translateX(0)}
        20%,60%{transform:translateX(-4px)}
        40%,80%{transform:translateX(4px)}
    }

    /* Success message (for magic link sent, etc) */
    .form-success{
        display:none;
        padding:12px 14px;
        border-radius:10px;
        background:#ecfdf5;
        border:1px solid #a7f3d0;
        color:#065f46;
        font-size:13px;
    }
    .form-success:not(:empty){display:block}

    /* Footer note */
    .login-footer{
        margin-top:24px;
        text-align:center;
        font-size:12.5px;
        color:#52635a;
    }
    .login-footer a{color:#056237;font-weight:600;text-decoration:none}
    .login-footer a:hover{text-decoration:underline}

    /* Reduced motion */
    @media (prefers-reduced-motion: reduce){
        .login-card,.input-wrapper input,.toggle-password,.submit-btn,.form-error{animation:none;transition:none}
        .login-card{opacity:1;transform:none}
    }

    /* Mobile refinements */
    @media (max-width:480px){
        .login-card{padding:24px 20px;border-radius:16px}
        .login-logo{width:56px;height:56px;border-radius:14px}
        .login-logo img{width:46px;height:46px}
        .login-card h1{font-size:24px}
        .input-wrapper input{min-height:46px;padding-right:44px}
        .submit-btn{min-height:48px}
        .form-options{flex-direction:column;align-items:flex-start;gap:8px}
    }
</style>

<section class="login-page" aria-label="Portal account sign in">
    <div class="login-card">
        <div class="login-logo" aria-hidden="true">
            <img src="<?= base_url('ict.png') ?>" alt="">
        </div>
        <h1>Account sign in</h1>
        <p class="login-sub">Staff and clients can sign in to the SKSU-IOMS Service Portal with their SKSU account.</p>

        <form method="post" id="loginForm" novalidate>
            <?= csrf_field() ?>

            <!-- Email field -->
            <div class="field">
                <label class="field-label" for="email">Email address</label>
                <div class="input-wrapper">
                    <input
                        id="email"
                        type="email"
                        name="email"
                        value="<?= esc(old('email')) ?>"
                        autocomplete="email"
                        required
                        placeholder="you@sksu.edu.ph"
                        aria-describedby="emailError"
                    >
                </div>
                <div class="form-error" id="emailError" aria-live="polite"></div>
            </div>

            <!-- Password field -->
            <div class="field">
                <label class="field-label" for="password">Password</label>
                <div class="input-wrapper">
                    <input
                        id="password"
                        type="password"
                        name="password"
                        autocomplete="current-password"
                        required
                        placeholder="••••••••"
                        aria-describedby="passwordError"
                    >
                    <button
                        type="button"
                        class="toggle-password"
                        aria-label="Show password"
                        aria-controls="password"
                        data-toggle-password
                    >
                        <svg class="icon-eye-open" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        <svg class="icon-eye-closed" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="display:none"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                    </button>
                </div>
                <div class="form-error" id="passwordError" aria-live="polite"></div>
            </div>

            <!-- Remember me & Forgot password -->
            <div class="form-options">
                <label class="remember-me">
                    <input type="checkbox" name="remember" value="1" <?= old('remember') ? 'checked' : '' ?>>
                    <span>Remember me</span>
                </label>
                
            </div>

            <!-- Server-side error/success messages -->
            <div class="form-error" id="serverError" aria-live="assertive"><?= session('error') ? esc(session('error')) : '' ?></div>
            <div class="form-success" id="serverSuccess" aria-live="polite"><?= session('success') ? esc(session('success')) : '' ?></div>

            <!-- Validation errors -->
            <?php if (session('errors')): ?>
                <div class="form-error" id="validationErrors" aria-live="assertive">
                    <?php
                    $errors = session('errors');
                    if (is_array($errors)) {
                        echo implode('<br>', array_map('esc', $errors));
                    } else {
                        echo esc($errors);
                    }
                    ?>
                </div>
            <?php endif; ?>

            <button type="submit" class="submit-btn" id="submitBtn">
                <span class="btn-text">Sign in</span>
                <span class="btn-loader" aria-hidden="true"><span class="spinner"></span></span>
            </button>
        </form>

        <div class="login-divider" aria-hidden="true">or</div>
        <a class="google-signin" href="<?= esc(site_url('auth/google')) ?>">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 48 48" aria-hidden="true">
                <path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5z"/>
                <path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.73 7.18l7.62 5.91c4.45-4.1 7.15-10.14 7.15-17.56z"/>
                <path fill="#FBBC05" d="M10.53 28.59A14.4 14.4 0 0 1 9.75 24c0-1.59.27-3.13.75-4.59l-7.98-6.19A23.9 23.9 0 0 0 0 24c0 3.88.93 7.56 2.56 10.78l7.97-6.19z"/>
                <path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.9-5.8l-7.62-5.91c-2.13 1.43-4.87 2.28-8.28 2.28-6.26 0-11.57-4.22-13.47-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48z"/>
            </svg>
            Continue with Google
        </a>
    </div>
</section>

<script>
// Password visibility toggle
(function() {
    const toggleBtn = document.querySelector('[data-toggle-password]');
    const passwordInput = document.getElementById('password');
    const eyeOpen = toggleBtn?.querySelector('.icon-eye-open');
    const eyeClosed = toggleBtn?.querySelector('.icon-eye-closed');

    if (!toggleBtn || !passwordInput) return;

    toggleBtn.addEventListener('click', function() {
        const isPassword = passwordInput.type === 'password';
        passwordInput.type = isPassword ? 'text' : 'password';
        toggleBtn.setAttribute('aria-label', isPassword ? 'Hide password' : 'Show password');
        eyeOpen.style.display = isPassword ? 'none' : 'block';
        eyeClosed.style.display = isPassword ? 'block' : 'none';
        passwordInput.focus();
    });
})();

// Form submission loading state
(function() {
    const form = document.getElementById('loginForm');
    const submitBtn = document.getElementById('submitBtn');

    if (!form || !submitBtn) return;

    form.addEventListener('submit', function() {
        // Don't show loading if form has validation errors
        if (!form.checkValidity()) return;

        submitBtn.classList.add('loading');
        submitBtn.disabled = true;
    });
})();

// Clear inline errors on input
(function() {
    document.querySelectorAll('.input-wrapper input').forEach(function(input) {
        input.addEventListener('input', function() {
            const errorId = this.id + 'Error';
            const errorEl = document.getElementById(errorId);
            if (errorEl) errorEl.textContent = '';
            this.style.borderColor = '';
            this.style.background = '';
        });

        input.addEventListener('blur', function() {
            if (this.value && this.checkValidity()) {
                this.style.borderColor = '#86efac';
                this.style.background = '#f9fefb';
            }
        });
    });
})();

// Focus first empty field on load
(function() {
    const emailInput = document.getElementById('email');
    const passwordInput = document.getElementById('password');
    if (emailInput && !emailInput.value) {
        emailInput.focus();
    } else if (passwordInput && !passwordInput.value) {
        passwordInput.focus();
    }
})();
</script>
<?= $this->endSection() ?>