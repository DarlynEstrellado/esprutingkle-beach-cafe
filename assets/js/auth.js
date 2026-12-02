/**
 * Esprutingkle Beach Cafe — Verified Gmail Login, Sign Up & 6-Digit OTP Flow
 */

(() => {
    let pendingEmail = '';
    let resetEmail = '';

    const alertBox = document.getElementById('authAlert');

    function setAlert(type, html) {
        alertBox.innerHTML = html ? `<div class="alert alert-${type}">${html}</div>` : '';
    }

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;');
    }

    function isValidGmail(email) {
        return /^[a-zA-Z0-9._%+\-]+@gmail\.com$/i.test(email.trim());
    }

    function switchView(view) {
        setAlert('', '');
        document.getElementById('loginForm').style.display = view === 'login' ? 'block' : 'none';
        document.getElementById('registerForm').style.display = view === 'register' ? 'block' : 'none';
        document.getElementById('verifyOtpForm').style.display = view === 'verify' ? 'block' : 'none';
        document.getElementById('forgotPanel').style.display = view === 'forgot' ? 'block' : 'none';

        const tabs = document.getElementById('authTabs');
        tabs.style.display = (view === 'login' || view === 'register') ? 'grid' : 'none';
        tabs.querySelectorAll('.auth-tab').forEach(btn => {
            btn.classList.toggle('active', btn.dataset.view === view);
        });
    }

    function showDevOtp(containerId, code) {
        const box = document.getElementById(containerId);
        if (!code) {
            box.innerHTML = '';
            return;
        }
        box.innerHTML = `
            <div class="alert alert-info" style="text-align:center;">
                <strong>Local Test Inbox Preview (SMTP not yet configured):</strong><br>
                Your 6-digit Gmail OTP is <code style="font-size:1.25rem;color:#FFFDF5;background:#1F3440;padding:4px 12px;border-radius:8px;letter-spacing:0.15em;">${escapeHtml(code)}</code>
            </div>
        `;
    }

    // Tab switching + support ?tab=register deep link
    document.querySelectorAll('.auth-tab').forEach(btn => {
        btn.addEventListener('click', () => switchView(btn.dataset.view));
    });
    const initTab = new URLSearchParams(window.location.search).get('tab');
    if (initTab === 'register') {
        switchView('register');
    }

    // Demo quick-fill buttons
    document.getElementById('fillCustomerDemo')?.addEventListener('click', () => {
        document.getElementById('loginEmail').value = 'guest.antique@gmail.com';
        document.getElementById('loginPassword').value = 'Guest@1234';
    });
    document.getElementById('fillAdminDemo')?.addEventListener('click', () => {
        document.getElementById('loginEmail').value = 'esprutingkle.admin@gmail.com';
        document.getElementById('loginPassword').value = 'Admin@1234';
    });

    // Login submit
    document.getElementById('loginForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        const email = document.getElementById('loginEmail').value.trim();
        const password = document.getElementById('loginPassword').value;

        if (!isValidGmail(email)) {
            setAlert('error', 'Please enter a valid <strong>@gmail.com</strong> email address.');
            return;
        }

        const btn = document.getElementById('loginSubmitBtn');
        btn.disabled = true;
        btn.textContent = 'Signing in...';

        try {
            const res = await fetch('api/auth.php?action=login', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'login', email, password }),
            });
            const data = await res.json();

            if (!data.success) {
                if (data.requires_verification) {
                    pendingEmail = data.email || email;
                    document.getElementById('otpTargetEmail').textContent = pendingEmail;
                    switchView('verify');
                    setAlert('info', escapeHtml(data.error) + ' Click <strong>Resend Code</strong> if you need a fresh OTP.');
                    return;
                }
                setAlert('error', escapeHtml(data.error || 'Login failed.'));
                return;
            }

            setAlert('success', escapeHtml(data.message));
            const params = new URLSearchParams(window.location.search);
            const redirect = params.get('redirect') || data.redirect || 'customer.php';
            setTimeout(() => { window.location.href = redirect; }, 450);
        } catch (err) {
            setAlert('error', 'Network error connecting to backend API.');
        } finally {
            btn.disabled = false;
            btn.textContent = 'Sign In with Gmail';
        }
    });

    // Register submit
    document.getElementById('registerForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        const full_name = document.getElementById('regName').value.trim();
        const email = document.getElementById('regEmail').value.trim();
        const phone = document.getElementById('regPhone').value.trim();
        const password = document.getElementById('regPassword').value;
        const confirm_password = document.getElementById('regConfirm').value;

        if (!isValidGmail(email)) {
            setAlert('error', 'Registration requires a valid <strong>@gmail.com</strong> address.');
            return;
        }
        if (password !== confirm_password) {
            setAlert('error', 'Passwords do not match.');
            return;
        }

        const btn = document.getElementById('regSubmitBtn');
        btn.disabled = true;
        btn.textContent = 'Sending Gmail OTP...';

        try {
            const res = await fetch('api/auth.php?action=register', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'register', full_name, email, phone, password, confirm_password }),
            });
            const data = await res.json();

            if (!data.success) {
                setAlert('error', escapeHtml(data.error || 'Registration failed.'));
                return;
            }

            pendingEmail = data.email;
            document.getElementById('otpTargetEmail').textContent = pendingEmail;
            switchView('verify');
            setAlert('success', escapeHtml(data.message));
            showDevOtp('devOtpBox', data.dev_otp_preview);
            document.getElementById('otpCodeInput').focus();
        } catch (err) {
            setAlert('error', 'Could not reach server. Make sure PHP and MySQL are running.');
        } finally {
            btn.disabled = false;
            btn.textContent = 'Send 6-Digit Gmail Verification Code';
        }
    });

    // Verify OTP submit
    document.getElementById('verifyOtpForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        const otp = document.getElementById('otpCodeInput').value.trim();
        const btn = document.getElementById('verifyOtpBtn');
        btn.disabled = true;
        btn.textContent = 'Verifying...';

        try {
            const res = await fetch('api/auth.php?action=verify_otp', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'verify_otp', email: pendingEmail, otp }),
            });
            const data = await res.json();
            if (!data.success) {
                setAlert('error', escapeHtml(data.error || 'Verification failed.'));
                return;
            }
            setAlert('success', escapeHtml(data.message));
            setTimeout(() => { window.location.href = data.redirect || 'customer.php'; }, 600);
        } catch (err) {
            setAlert('error', 'Network error.');
        } finally {
            btn.disabled = false;
            btn.textContent = 'Verify & Activate Account';
        }
    });

    // Resend OTP
    document.getElementById('resendOtpBtn').addEventListener('click', async () => {
        if (!pendingEmail) return;
        const res = await fetch('api/auth.php?action=resend_otp', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'resend_otp', email: pendingEmail }),
        });
        const data = await res.json();
        if (data.success) {
            setAlert('success', escapeHtml(data.message));
            showDevOtp('devOtpBox', data.dev_otp_preview);
        } else {
            setAlert('error', escapeHtml(data.error || 'Could not resend OTP.'));
        }
    });

    // Forgot Password flow
    document.getElementById('showForgotBtn').addEventListener('click', () => {
        switchView('forgot');
        document.getElementById('resetConfirmForm').style.display = 'none';
    });
    document.getElementById('backToLoginFromOtp').addEventListener('click', () => switchView('login'));
    document.getElementById('backToLoginFromForgot').addEventListener('click', () => switchView('login'));

    document.getElementById('forgotRequestForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        resetEmail = document.getElementById('forgotEmail').value.trim();
        const res = await fetch('api/auth.php?action=forgot_password', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'forgot_password', email: resetEmail }),
        });
        const data = await res.json();
        if (!data.success) {
            setAlert('error', escapeHtml(data.error));
            return;
        }
        setAlert('success', escapeHtml(data.message));
        document.getElementById('resetConfirmForm').style.display = 'block';
        showDevOtp('devResetOtpBox', data.dev_otp_preview);
    });

    document.getElementById('resetConfirmForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        const otp = document.getElementById('resetOtpInput').value.trim();
        const new_password = document.getElementById('resetNewPassword').value;
        const res = await fetch('api/auth.php?action=reset_password', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'reset_password', email: resetEmail, otp, new_password }),
        });
        const data = await res.json();
        if (!data.success) {
            setAlert('error', escapeHtml(data.error));
            return;
        }
        switchView('login');
        document.getElementById('loginEmail').value = resetEmail;
        setAlert('success', escapeHtml(data.message));
    });
})();
