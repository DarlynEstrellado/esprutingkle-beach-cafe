<?php
/**
 * Esprutingkle Beach Cafe - Authentication & Verified Gmail API
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/mailer.php';

start_secure_session();
$action = $_GET['action'] ?? ($_POST['action'] ?? '');
$input = get_json_input();
if (!$action && isset($input['action'])) {
    $action = $input['action'];
}

$pdo = Database::getConnection();

switch ($action) {
    case 'me':
        $user = current_user();
        json_response([
            'success'      => true,
            'authenticated'=> $user !== null,
            'user'         => $user,
            'csrf_token'   => get_csrf_token(),
            'smtp_enabled' => SMTP_ENABLED,
        ]);
        break;

    case 'register':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            json_response(['success' => false, 'error' => 'POST required.'], 405);
        }

        $fullName = trim((string)($input['full_name'] ?? ''));
        $rawEmail = (string)($input['email'] ?? '');
        $phone = trim((string)($input['phone'] ?? ''));
        $password = (string)($input['password'] ?? '');
        $confirm = (string)($input['confirm_password'] ?? '');

        if (mb_strlen($fullName) < 2) {
            json_response(['success' => false, 'error' => 'Please enter your full name.'], 422);
        }

        $email = normalize_and_validate_gmail($rawEmail);
        if (!$email) {
            json_response([
                'success' => false,
                'error'   => 'A valid @gmail.com address is required to register at Esprutingkle Beach Cafe.',
            ], 422);
        }

        if (strlen($password) < 8 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
            json_response([
                'success' => false,
                'error'   => 'Password must be at least 8 characters and include both letters and numbers.',
            ], 422);
        }

        if ($confirm !== '' && $password !== $confirm) {
            json_response(['success' => false, 'error' => 'Passwords do not match.'], 422);
        }

        if ($phone !== '' && !preg_match('/^[0-9+\-\s]{7,20}$/', $phone)) {
            json_response(['success' => false, 'error' => 'Please enter a valid mobile number (e.g., 09171234567).'], 422);
        }

        // Check existing account
        $existingStmt = $pdo->prepare('SELECT id, is_verified FROM users WHERE email = ?');
        $existingStmt->execute([$email]);
        $existing = $existingStmt->fetch();

        $otp = generate_otp_code();
        $expiresAt = date('Y-m-d H:i:s', time() + (OTP_EXPIRY_MINUTES * 60));
        $hash = password_hash($password, PASSWORD_DEFAULT);

        if ($existing) {
            if ((int)$existing['is_verified'] === 1) {
                json_response(['success' => false, 'error' => 'This Gmail address is already registered and verified. Please log in instead.'], 409);
            }
            // Refresh unverified account
            $upd = $pdo->prepare(
                'UPDATE users SET full_name = ?, phone = ?, password_hash = ?, verification_code = ?, verification_expires_at = ? WHERE id = ?'
            );
            $upd->execute([$fullName, $phone ?: null, $hash, $otp, $expiresAt, $existing['id']]);
        } else {
            $ins = $pdo->prepare(
                "INSERT INTO users (full_name, email, phone, password_hash, role, is_verified, verification_code, verification_expires_at)
                 VALUES (?, ?, ?, ?, 'customer', 0, ?, ?)"
            );
            $ins->execute([$fullName, $email, $phone ?: null, $hash, $otp, $expiresAt]);
        }

        $mailResult = Mailer::sendOtp($email, $fullName, $otp, 'Gmail Verification');

        if (LIVE_MAIL_ENABLED && $mailResult['status'] === 'failed') {
            json_response([
                'success' => false,
                'error'   => 'Could not send Gmail verification code: ' . $mailResult['error'],
            ], 500);
        }

        $payload = [
            'success'          => true,
            'message'          => "A 6-digit verification code has been sent to $email. Please check your Gmail inbox (and Spam folder).",
            'email'            => $email,
            'expires_minutes'  => OTP_EXPIRY_MINUTES,
            'delivery_mode'    => $mailResult['mode'],
        ];
        if (!LIVE_MAIL_ENABLED && DEV_MAIL_PREVIEW) {
            $payload['dev_otp_preview'] = $otp;
            $payload['dev_notice'] = 'Preview Mode: No live Gmail bridge/SMTP configured yet, so your 6-digit code is shown here.';
        }
        json_response($payload, 201);
        break;

    case 'verify_otp':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            json_response(['success' => false, 'error' => 'POST required.'], 405);
        }

        $email = normalize_and_validate_gmail((string)($input['email'] ?? ''));
        $code = preg_replace('/\D/', '', (string)($input['otp'] ?? ''));

        if (!$email || strlen($code) !== 6) {
            json_response(['success' => false, 'error' => 'Please enter your Gmail address and the 6-digit verification code.'], 422);
        }

        $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user) {
            json_response(['success' => false, 'error' => 'No registration found for this Gmail address.'], 404);
        }

        if ((int)$user['is_verified'] === 1) {
            login_user_session($user);
            json_response([
                'success'  => true,
                'message'  => 'Your Gmail is already verified. Signed you in!',
                'redirect' => $user['role'] === 'admin' ? 'admin.php#panel-reservations' : 'index.php',
            ]);
        }

        if (!$user['verification_code'] || !hash_equals((string)$user['verification_code'], $code)) {
            json_response(['success' => false, 'error' => 'Invalid verification code. Please check your Gmail and try again.'], 422);
        }

        if ($user['verification_expires_at'] && strtotime($user['verification_expires_at']) < time()) {
            json_response(['success' => false, 'error' => 'This verification code has expired. Please request a new code.'], 422);
        }

        $pdo->prepare('UPDATE users SET is_verified = 1, verification_code = NULL, verification_expires_at = NULL WHERE id = ?')
            ->execute([$user['id']]);

        $user['is_verified'] = 1;
        login_user_session($user);

        json_response([
            'success'  => true,
            'message'  => 'Gmail verified! Welcome to Esprutingkle Beach Cafe.',
            'user'     => [
                'id'        => (int)$user['id'],
                'full_name' => $user['full_name'],
                'email'     => $user['email'],
                'role'      => $user['role'],
            ],
            'redirect' => $user['role'] === 'admin' ? 'admin.php#panel-reservations' : 'index.php',
        ]);
        break;

    case 'resend_otp':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            json_response(['success' => false, 'error' => 'POST required.'], 405);
        }

        $email = normalize_and_validate_gmail((string)($input['email'] ?? ''));
        if (!$email) {
            json_response(['success' => false, 'error' => 'Please enter a valid @gmail.com address.'], 422);
        }

        $stmt = $pdo->prepare('SELECT id, full_name, is_verified FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user) {
            json_response(['success' => false, 'error' => 'Account not found for that Gmail address.'], 404);
        }
        if ((int)$user['is_verified'] === 1) {
            json_response(['success' => false, 'error' => 'This account is already verified. Please log in.'], 400);
        }

        $otp = generate_otp_code();
        $expiresAt = date('Y-m-d H:i:s', time() + (OTP_EXPIRY_MINUTES * 60));
        $pdo->prepare('UPDATE users SET verification_code = ?, verification_expires_at = ? WHERE id = ?')
            ->execute([$otp, $expiresAt, $user['id']]);

        $mailResult = Mailer::sendOtp($email, $user['full_name'], $otp, 'Gmail Verification');
        if (LIVE_MAIL_ENABLED && $mailResult['status'] === 'failed') {
            json_response(['success' => false, 'error' => 'Could not resend Gmail code: ' . $mailResult['error']], 500);
        }
        $payload = [
            'success'       => true,
            'message'       => "A fresh 6-digit code has been sent to $email.",
            'delivery_mode' => $mailResult['mode'],
        ];
        if (!LIVE_MAIL_ENABLED && DEV_MAIL_PREVIEW) {
            $payload['dev_otp_preview'] = $otp;
        }
        json_response($payload);
        break;

    case 'login':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            json_response(['success' => false, 'error' => 'POST required.'], 405);
        }

        $email = normalize_and_validate_gmail((string)($input['email'] ?? ''));
        $password = (string)($input['password'] ?? '');

        if (!$email || $password === '') {
            json_response(['success' => false, 'error' => 'Please enter your verified @gmail.com address and password.'], 422);
        }

        $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            json_response(['success' => false, 'error' => 'Incorrect Gmail address or password.'], 401);
        }

        if ((int)$user['is_verified'] !== 1) {
            json_response([
                'success'             => false,
                'requires_verification'=> true,
                'email'               => $user['email'],
                'error'               => 'Please verify your Gmail address with the 6-digit code before signing in.',
            ], 403);
        }

        login_user_session($user);

        json_response([
            'success'  => true,
            'message'  => 'Welcome back, ' . $user['full_name'] . '!',
            'user'     => [
                'id'        => (int)$user['id'],
                'full_name' => $user['full_name'],
                'email'     => $user['email'],
                'phone'     => $user['phone'],
                'role'      => $user['role'],
            ],
            'redirect' => $user['role'] === 'admin' ? 'admin.php#panel-reservations' : 'index.php',
        ]);
        break;

    case 'forgot_password':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            json_response(['success' => false, 'error' => 'POST required.'], 405);
        }
        $email = normalize_and_validate_gmail((string)($input['email'] ?? ''));
        if (!$email) {
            json_response(['success' => false, 'error' => 'Enter a valid @gmail.com address.'], 422);
        }
        $stmt = $pdo->prepare('SELECT id, full_name FROM users WHERE email = ? AND is_verified = 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        if (!$user) {
            json_response(['success' => false, 'error' => 'No verified account found for this Gmail address.'], 404);
        }

        $otp = generate_otp_code();
        $expiresAt = date('Y-m-d H:i:s', time() + (OTP_EXPIRY_MINUTES * 60));
        $pdo->prepare('UPDATE users SET reset_code = ?, reset_expires_at = ? WHERE id = ?')
            ->execute([$otp, $expiresAt, $user['id']]);

        $mailResult = Mailer::sendOtp($email, $user['full_name'], $otp, 'Password Reset');
        if (LIVE_MAIL_ENABLED && $mailResult['status'] === 'failed') {
            json_response(['success' => false, 'error' => 'Could not send reset email: ' . $mailResult['error']], 500);
        }
        $payload = [
            'success' => true,
            'message' => "Password reset code sent to $email.",
        ];
        if (!LIVE_MAIL_ENABLED && DEV_MAIL_PREVIEW) {
            $payload['dev_otp_preview'] = $otp;
        }
        json_response($payload);
        break;

    case 'reset_password':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            json_response(['success' => false, 'error' => 'POST required.'], 405);
        }
        $email = normalize_and_validate_gmail((string)($input['email'] ?? ''));
        $code = preg_replace('/\D/', '', (string)($input['otp'] ?? ''));
        $newPassword = (string)($input['new_password'] ?? '');

        if (!$email || strlen($code) !== 6) {
            json_response(['success' => false, 'error' => 'Valid Gmail and 6-digit reset code required.'], 422);
        }
        if (strlen($newPassword) < 8 || !preg_match('/[A-Za-z]/', $newPassword) || !preg_match('/\d/', $newPassword)) {
            json_response(['success' => false, 'error' => 'New password must be at least 8 characters with letters and numbers.'], 422);
        }

        $stmt = $pdo->prepare('SELECT id, reset_code, reset_expires_at FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || !$user['reset_code'] || !hash_equals((string)$user['reset_code'], $code)) {
            json_response(['success' => false, 'error' => 'Invalid password reset code.'], 422);
        }
        if ($user['reset_expires_at'] && strtotime($user['reset_expires_at']) < time()) {
            json_response(['success' => false, 'error' => 'Reset code expired. Please request a new one.'], 422);
        }

        $pdo->prepare('UPDATE users SET password_hash = ?, reset_code = NULL, reset_expires_at = NULL WHERE id = ?')
            ->execute([password_hash($newPassword, PASSWORD_DEFAULT), $user['id']]);

        json_response(['success' => true, 'message' => 'Password updated! You can now log in with your new password.']);
        break;

    case 'update_profile':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            json_response(['success' => false, 'error' => 'POST required.'], 405);
        }
        $user = require_auth_api();
        $fullName = trim((string)($input['full_name'] ?? $user['full_name']));
        $phone = trim((string)($input['phone'] ?? ($user['phone'] ?? '')));

        if (mb_strlen($fullName) < 2) {
            json_response(['success' => false, 'error' => 'Full name is too short.'], 422);
        }

        $pdo->prepare('UPDATE users SET full_name = ?, phone = ? WHERE id = ?')
            ->execute([$fullName, $phone ?: null, $user['id']]);

        json_response(['success' => true, 'message' => 'Profile updated successfully.']);
        break;

    case 'logout':
        logout_user_session();
        json_response(['success' => true, 'message' => 'Signed out successfully.']);
        break;

    default:
        json_response(['success' => false, 'error' => 'Unknown auth action.'], 400);
}
