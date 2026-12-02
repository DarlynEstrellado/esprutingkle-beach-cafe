<?php
require_once __DIR__ . '/includes/auth.php';
$user = current_user();
if ($user && (int)$user['is_verified'] === 1) {
    header('Location: ' . ($user['role'] === 'admin' ? 'admin.php' : 'customer.php'));
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verified Gmail Login & Sign Up — <?= htmlspecialchars(APP_NAME) ?></title>
    <link rel="stylesheet" href="assets/css/style.css?v=<?= @filemtime(__DIR__ . '/assets/css/style.css') ?: time() ?>">
</head>
<body class="auth-body">
    <div class="auth-card">
        <div class="auth-brand">
            <a href="index.php" style="display:inline-block;margin-bottom:10px;font-size:0.82rem;color:var(--text-muted);">← Back to Esprutingkle Beach Cafe</a>
            <div><span class="brand-badge">VERIFIED GMAIL ACCESS</span></div>
            <h1>Esprutingkle Beach Cafe</h1>
            <p><?= htmlspecialchars(APP_LOCATION) ?></p>
        </div>

        <div class="auth-tabs" id="authTabs">
            <button type="button" class="auth-tab active" data-view="login">Sign In</button>
            <button type="button" class="auth-tab" data-view="register">Create Account</button>
        </div>

        <div id="authAlert"></div>

        <!-- Login Form -->
        <form id="loginForm" class="auth-panel">
            <div class="form-group">
                <label for="loginEmail">Verified Gmail Address *</label>
                <input type="email" id="loginEmail" class="form-control" placeholder="yourname@gmail.com" required>
            </div>
            <div class="form-group">
                <label for="loginPassword">Password *</label>
                <input type="password" id="loginPassword" class="form-control" placeholder="Enter your password" required>
            </div>
            <div style="text-align:right;margin:-6px 0 14px;">
                <button type="button" id="showForgotBtn" style="background:none;border:none;color:var(--sunset);font-size:0.83rem;cursor:pointer;font-weight:600;">
                    Forgot password?
                </button>
            </div>
            <button type="submit" class="btn btn-primary btn-block" id="loginSubmitBtn">Sign In with Gmail</button>

            <div style="margin-top:18px;padding:12px 14px;background:var(--beige);border:1px solid var(--gold);border-radius:12px;font-size:0.8rem;color:var(--text-muted);">
                <strong style="color:var(--navy);display:block;margin-bottom:6px;">Quick Demo Credentials (Verified):</strong>
                <div style="display:flex;gap:8px;flex-wrap:wrap;">
                    <button type="button" class="btn btn-sm btn-outline" id="fillCustomerDemo">Fill Customer Demo</button>
                    <button type="button" class="btn btn-sm btn-outline" id="fillAdminDemo">Fill Cafe Admin Demo</button>
                </div>
            </div>
        </form>

        <!-- Register Form -->
        <form id="registerForm" class="auth-panel" style="display:none;">
            <div class="form-group">
                <label for="regName">Full Name *</label>
                <input type="text" id="regName" class="form-control" placeholder="Juan Dela Cruz" required>
            </div>
            <div class="form-group">
                <label for="regEmail">Gmail Address (@gmail.com only) *</label>
                <input type="email" id="regEmail" class="form-control" placeholder="juandelacruz@gmail.com" required>
                <small style="color:var(--text-muted);font-size:0.77rem;">We'll send a 6-digit verification code to confirm your Gmail.</small>
            </div>
            <div class="form-group">
                <label for="regPhone">Mobile Number *</label>
                <input type="tel" id="regPhone" class="form-control" placeholder="09XX XXX XXXX" required>
            </div>
            <div class="form-group">
                <label for="regPassword">Password *</label>
                <input type="password" id="regPassword" class="form-control" placeholder="Min. 8 characters (letters + numbers)" required>
            </div>
            <div class="form-group">
                <label for="regConfirm">Confirm Password *</label>
                <input type="password" id="regConfirm" class="form-control" placeholder="Re-enter your password" required>
            </div>
            <button type="submit" class="btn btn-primary btn-block" id="regSubmitBtn">Send 6-Digit Gmail Verification Code</button>
        </form>

        <!-- 6-Digit Gmail OTP Verification Panel -->
        <form id="verifyOtpForm" class="auth-panel" style="display:none;">
            <div style="text-align:center;margin-bottom:14px;">
                <h3 style="margin:0 0 6px;font-family:var(--font-display);">Verify Your Gmail</h3>
                <p style="margin:0;color:var(--text-muted);font-size:0.86rem;">
                    Enter the 6-digit code sent to <strong id="otpTargetEmail" style="color:var(--sand);"></strong>
                </p>
            </div>
            <div id="devOtpBox"></div>
            <div class="form-group">
                <label for="otpCodeInput">6-Digit Verification Code</label>
                <input type="text" id="otpCodeInput" class="form-control otp-input" maxlength="6" inputmode="numeric" placeholder="000000" required>
            </div>
            <button type="submit" class="btn btn-lagoon btn-block" id="verifyOtpBtn">Verify & Activate Account</button>
            <div style="display:flex;justify-content:space-between;align-items:center;margin-top:14px;font-size:0.84rem;">
                <button type="button" id="resendOtpBtn" class="btn btn-sm btn-outline">Resend Code</button>
                <button type="button" id="backToLoginFromOtp" style="background:none;border:none;color:var(--text-muted);cursor:pointer;">← Back to Sign In</button>
            </div>
        </form>

        <!-- Forgot / Reset Password Panel -->
        <div id="forgotPanel" class="auth-panel" style="display:none;">
            <h3 style="margin:0 0 6px;font-family:var(--font-display);">Reset Password</h3>
            <p style="margin:0 0 14px;color:var(--text-muted);font-size:0.86rem;">
                Enter your verified Gmail address to receive a 6-digit password reset code.
            </p>
            <form id="forgotRequestForm">
                <div class="form-group">
                    <label for="forgotEmail">Verified Gmail Address</label>
                    <input type="email" id="forgotEmail" class="form-control" placeholder="yourname@gmail.com" required>
                </div>
                <button type="submit" class="btn btn-primary btn-block">Send Reset Code</button>
            </form>

            <form id="resetConfirmForm" style="display:none;margin-top:14px;">
                <div id="devResetOtpBox"></div>
                <div class="form-group">
                    <label for="resetOtpInput">6-Digit Reset Code</label>
                    <input type="text" id="resetOtpInput" class="form-control otp-input" maxlength="6" inputmode="numeric" placeholder="000000" required>
                </div>
                <div class="form-group">
                    <label for="resetNewPassword">New Password</label>
                    <input type="password" id="resetNewPassword" class="form-control" placeholder="Min. 8 chars (letters + numbers)" required>
                </div>
                <button type="submit" class="btn btn-lagoon btn-block">Update Password</button>
            </form>

            <div style="text-align:center;margin-top:14px;">
                <button type="button" id="backToLoginFromForgot" style="background:none;border:none;color:var(--sunset);cursor:pointer;font-weight:600;font-size:0.86rem;">
                    ← Back to Sign In
                </button>
            </div>
        </div>
    </div>

    <script src="assets/js/auth.js"></script>
</body>
</html>
