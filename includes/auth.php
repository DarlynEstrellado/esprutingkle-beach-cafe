<?php
/**
 * Esprutingkle Beach Cafe - Authentication, Gmail Validation & Security Helpers
 */

require_once __DIR__ . '/../config/db.php';

function start_secure_session(): void {
    if (session_status() === PHP_SESSION_NONE) {
        $localSessions = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'sessions';
        if (!is_dir($localSessions)) {
            @mkdir($localSessions, 0777, true);
        }
        if (is_dir($localSessions) && @is_writable($localSessions)) {
            session_save_path($localSessions);
        }
        session_set_cookie_params([
            'lifetime' => SESSION_LIFETIME,
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}

function get_csrf_token(): string {
    start_secure_session();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function current_user(): ?array {
    start_secure_session();
    if (empty($_SESSION['user_id'])) {
        return null;
    }

    static $cached = null;
    if ($cached !== null && (int)$cached['id'] === (int)$_SESSION['user_id']) {
        return $cached;
    }

    $pdo = Database::getConnection();
    $stmt = $pdo->prepare(
        'SELECT id, full_name, email, phone, role, is_verified, created_at FROM users WHERE id = ?'
    );
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();

    if (!$user) {
        unset($_SESSION['user_id'], $_SESSION['user_role']);
        return null;
    }

    $cached = $user;
    return $user;
}

function login_user_session(array $user): void {
    start_secure_session();
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$user['id'];
    $_SESSION['user_role'] = $user['role'];
}

function logout_user_session(): void {
    start_secure_session();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}

function require_auth_api(): array {
    $user = current_user();
    if (!$user) {
        json_response(['success' => false, 'error' => 'Please sign in with your verified Gmail account to continue.'], 401);
    }
    if ((int)$user['is_verified'] !== 1) {
        json_response(['success' => false, 'error' => 'Your Gmail account is not verified yet. Please complete OTP verification.'], 403);
    }
    return $user;
}

function require_admin_api(): array {
    $user = require_auth_api();
    if ($user['role'] !== 'admin') {
        json_response(['success' => false, 'error' => 'Admin privileges required.'], 403);
    }
    return $user;
}

/**
 * Strictly enforce valid @gmail.com email addresses.
 */
function normalize_and_validate_gmail(string $email): ?string {
    $clean = strtolower(trim($email));
    if (!filter_var($clean, FILTER_VALIDATE_EMAIL)) {
        return null;
    }
    if (!preg_match('/^[a-z0-9._%+\-]+@gmail\.com$/', $clean)) {
        return null;
    }
    return $clean;
}

function generate_otp_code(): string {
    return str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
}

function generate_reservation_ref(PDO $pdo): string {
    $year = date('Y');
    for ($i = 0; $i < 10; $i++) {
        $code = 'ESP-' . $year . '-' . random_int(1000, 9999);
        $stmt = $pdo->prepare('SELECT id FROM reservations WHERE reference_code = ?');
        $stmt->execute([$code]);
        if (!$stmt->fetch()) {
            return $code;
        }
    }
    return 'ESP-' . $year . '-' . strtoupper(bin2hex(random_bytes(3)));
}

function get_time_slots(): array {
    return [
        '7:00 AM - 9:30 AM (Breakfast)',
        '10:00 AM - 12:00 PM (Brunch)',
        '12:00 PM - 2:30 PM (Lunch)',
        '2:30 PM - 5:00 PM (Afternoon Merienda)',
        '5:00 PM - 7:00 PM (Sunset)',
        '7:00 PM - 10:00 PM (Starlit Dinner)',
    ];
}
