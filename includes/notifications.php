<?php
/**
 * Esprutingkle Beach Cafe — In-App Notification Helper (Admin & Customer)
 * Automatically creates the `notifications` table if missing so deployments
 * never break even without re-running setup.php.
 */

function notif_truncate(string $str, int $max): string {
    if (function_exists('mb_substr')) {
        return mb_substr($str, 0, $max);
    }
    return substr($str, 0, $max);
}

function ensure_notifications_table(PDO $pdo): void {
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `notifications` (
            `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `user_id` INT UNSIGNED DEFAULT NULL,
            `target_role` ENUM('admin', 'customer') NOT NULL DEFAULT 'customer',
            `title` VARCHAR(160) NOT NULL,
            `message` VARCHAR(360) NOT NULL,
            `type` ENUM('booking', 'status', 'cancel', 'system') NOT NULL DEFAULT 'booking',
            `reference_code` VARCHAR(40) DEFAULT NULL,
            `link_url` VARCHAR(160) DEFAULT NULL,
            `is_read` TINYINT(1) NOT NULL DEFAULT 0,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX `idx_notif_role_read` (`target_role`, `is_read`),
            INDEX `idx_notif_user_read` (`user_id`, `is_read`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
}

function push_notification(
    PDO $pdo,
    string $targetRole,
    ?int $userId,
    string $title,
    string $message,
    string $type = 'booking',
    ?string $refCode = null,
    ?string $linkUrl = null
): void {
    try {
        ensure_notifications_table($pdo);
        $stmt = $pdo->prepare(
            'INSERT INTO notifications (user_id, target_role, title, message, type, reference_code, link_url, is_read)
             VALUES (?, ?, ?, ?, ?, ?, ?, 0)'
        );
        $stmt->execute([
            $userId,
            $targetRole === 'admin' ? 'admin' : 'customer',
            notif_truncate($title, 160),
            notif_truncate($message, 360),
            in_array($type, ['booking', 'status', 'cancel', 'system'], true) ? $type : 'booking',
            $refCode,
            $linkUrl,
        ]);
    } catch (Throwable $e) {
        // Non-blocking: never break bookings if notification insert fails
    }
}

/**
 * If a user has zero notifications yet, backfill recent reservation alerts
 * so the notification bell is immediately useful on existing databases.
 */
function backfill_initial_notifications(PDO $pdo, array $user): void {
    try {
        ensure_notifications_table($pdo);
        $isAdmin = ($user['role'] ?? '') === 'admin';

        if ($isAdmin) {
            $cnt = (int)$pdo->query("SELECT COUNT(*) FROM notifications WHERE target_role = 'admin'")->fetchColumn();
            if ($cnt > 0) {
                return;
            }
            $rows = $pdo->query(
                "SELECT r.reference_code, r.status, r.reservation_date, r.guests_count, r.created_at,
                        u.full_name AS customer_name, cz.name AS zone_name
                 FROM reservations r
                 INNER JOIN users u ON u.id = r.user_id
                 INNER JOIN cafe_zones cz ON cz.id = r.zone_id
                 ORDER BY r.created_at DESC
                 LIMIT 8"
            )->fetchAll();

            $ins = $pdo->prepare(
                "INSERT INTO notifications (user_id, target_role, title, message, type, reference_code, link_url, is_read, created_at)
                 VALUES (NULL, 'admin', ?, ?, ?, ?, 'admin.php', ?, ?)"
            );
            foreach ($rows as $r) {
                $isPending = $r['status'] === 'pending';
                $title = $isPending
                    ? 'Pending Reservation Approval'
                    : 'Reservation ' . ucfirst(str_replace('_', ' ', $r['status']));
                $msg = sprintf(
                    '%s — %s (%d pax) on %s [%s]',
                    $r['customer_name'],
                    $r['zone_name'],
                    (int)$r['guests_count'],
                    $r['reservation_date'],
                    $r['reference_code']
                );
                $ins->execute([
                    notif_truncate($title, 160),
                    notif_truncate($msg, 360),
                    $r['status'] === 'cancelled' ? 'cancel' : ($isPending ? 'booking' : 'status'),
                    $r['reference_code'],
                    $isPending ? 0 : 1,
                    $r['created_at'],
                ]);
            }
        } else {
            $uid = (int)$user['id'];
            $cStmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE target_role = 'customer' AND user_id = ?");
            $cStmt->execute([$uid]);
            if ((int)$cStmt->fetchColumn() > 0) {
                return;
            }
            $rStmt = $pdo->prepare(
                "SELECT r.reference_code, r.status, r.reservation_date, r.time_slot, r.created_at, cz.name AS zone_name
                 FROM reservations r
                 INNER JOIN cafe_zones cz ON cz.id = r.zone_id
                 WHERE r.user_id = ?
                 ORDER BY r.created_at DESC
                 LIMIT 8"
            );
            $rStmt->execute([$uid]);
            $rows = $rStmt->fetchAll();

            $ins = $pdo->prepare(
                "INSERT INTO notifications (user_id, target_role, title, message, type, reference_code, link_url, is_read, created_at)
                 VALUES (?, 'customer', ?, ?, ?, ?, 'customer.php', 0, ?)"
            );
            foreach ($rows as $r) {
                $statusPretty = ucfirst(str_replace('_', ' ', $r['status']));
                $title = 'Booking ' . $statusPretty . ' • ' . $r['reference_code'];
                $msg = sprintf(
                    '%s on %s (%s). Tap to view your reservation details.',
                    $r['zone_name'],
                    $r['reservation_date'],
                    $r['time_slot']
                );
                $ins->execute([
                    $uid,
                    notif_truncate($title, 160),
                    notif_truncate($msg, 360),
                    $r['status'] === 'cancelled' ? 'cancel' : 'status',
                    $r['reference_code'],
                    $r['created_at'],
                ]);
            }
        }
    } catch (Throwable $e) {
        // Ignore backfill errors safely
    }
}
