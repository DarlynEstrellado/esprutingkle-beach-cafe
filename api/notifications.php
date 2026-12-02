<?php
/**
 * Esprutingkle Beach Cafe — Notifications API (Both Admin & Customer)
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/notifications.php';

$user = require_auth_api();
$action = $_GET['action'] ?? ($_POST['action'] ?? 'list');
$input = get_json_input();
if (isset($input['action'])) {
    $action = $input['action'];
}

try {
    $pdo = Database::getConnection();
    ensure_notifications_table($pdo);
} catch (Throwable $e) {
    json_response(['success' => false, 'error' => 'Notifications unavailable: ' . $e->getMessage(), 'unread_count' => 0, 'notifications' => []], 500);
}

$isAdmin = ($user['role'] ?? '') === 'admin';
$uid = (int)$user['id'];

switch ($action) {
    case 'list':
        backfill_initial_notifications($pdo, $user);

        if ($isAdmin) {
            $stmt = $pdo->query(
                "SELECT id, title, message, type, reference_code, link_url, is_read, created_at
                 FROM notifications
                 WHERE target_role = 'admin'
                 ORDER BY is_read ASC, created_at DESC, id DESC
                 LIMIT 25"
            );
            $items = $stmt->fetchAll();
            $unread = (int)$pdo->query(
                "SELECT COUNT(*) FROM notifications WHERE target_role = 'admin' AND is_read = 0"
            )->fetchColumn();
        } else {
            $stmt = $pdo->prepare(
                "SELECT id, title, message, type, reference_code, link_url, is_read, created_at
                 FROM notifications
                 WHERE target_role = 'customer' AND user_id = ?
                 ORDER BY is_read ASC, created_at DESC, id DESC
                 LIMIT 25"
            );
            $stmt->execute([$uid]);
            $items = $stmt->fetchAll();

            $uStmt = $pdo->prepare(
                "SELECT COUNT(*) FROM notifications WHERE target_role = 'customer' AND user_id = ? AND is_read = 0"
            );
            $uStmt->execute([$uid]);
            $unread = (int)$uStmt->fetchColumn();
        }

        foreach ($items as &$it) {
            $it['id'] = (int)$it['id'];
            $it['is_read'] = (int)$it['is_read'];
        }
        unset($it);

        json_response([
            'success'       => true,
            'unread_count'  => $unread,
            'notifications' => $items,
        ]);
        break;

    case 'mark_read':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            json_response(['success' => false, 'error' => 'POST required.'], 405);
        }
        $nid = (int)($input['id'] ?? 0);
        if ($nid <= 0) {
            json_response(['success' => false, 'error' => 'Invalid notification ID.'], 422);
        }
        if ($isAdmin) {
            $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND target_role = 'admin'")
                ->execute([$nid]);
        } else {
            $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND target_role = 'customer' AND user_id = ?")
                ->execute([$nid, $uid]);
        }
        json_response(['success' => true]);
        break;

    case 'mark_all_read':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            json_response(['success' => false, 'error' => 'POST required.'], 405);
        }
        if ($isAdmin) {
            $pdo->exec("UPDATE notifications SET is_read = 1 WHERE target_role = 'admin' AND is_read = 0");
        } else {
            $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE target_role = 'customer' AND user_id = ? AND is_read = 0")
                ->execute([$uid]);
        }
        json_response(['success' => true, 'message' => 'All notifications marked as read.']);
        break;

    default:
        json_response(['success' => false, 'error' => 'Unknown notification action.'], 400);
}
