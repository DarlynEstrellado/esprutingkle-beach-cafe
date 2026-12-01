<?php
/**
 * Esprutingkle Beach Cafe - Admin Analytics, Customers, Zones & Email Outbox API
 */

require_once __DIR__ . '/../includes/auth.php';

require_admin_api();
$action = $_GET['action'] ?? ($_POST['action'] ?? 'dashboard');
$input = get_json_input();
if (isset($input['action'])) {
    $action = $input['action'];
}

$pdo = Database::getConnection();

switch ($action) {
    case 'dashboard':
        $today = date('Y-m-d');

        $kpis = [
            'pending_reservations'   => (int)$pdo->query("SELECT COUNT(*) FROM reservations WHERE status = 'pending'")->fetchColumn(),
            'confirmed_reservations' => (int)$pdo->query("SELECT COUNT(*) FROM reservations WHERE status = 'confirmed'")->fetchColumn(),
            'today_reservations'     => (int)$pdo->query("SELECT COUNT(*) FROM reservations WHERE reservation_date = '$today' AND status IN ('pending','confirmed','checked_in')")->fetchColumn(),
            'today_guests'           => (int)$pdo->query("SELECT COALESCE(SUM(guests_count), 0) FROM reservations WHERE reservation_date = '$today' AND status IN ('pending','confirmed','checked_in')")->fetchColumn(),
            'verified_customers'     => (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'customer' AND is_verified = 1")->fetchColumn(),
            'total_menu_items'       => (int)$pdo->query("SELECT COUNT(*) FROM menu_items")->fetchColumn(),
            'available_menu_items'   => (int)$pdo->query("SELECT COUNT(*) FROM menu_items WHERE is_available = 1")->fetchColumn(),
            'preorder_revenue'       => (float)$pdo->query("SELECT COALESCE(SUM(preorder_total), 0) FROM reservations WHERE status IN ('confirmed','checked_in','completed')")->fetchColumn(),
        ];

        $zoneStats = $pdo->query(
            "SELECT cz.name, cz.total_units, COUNT(r.id) AS total_bookings
             FROM cafe_zones cz
             LEFT JOIN reservations r ON r.zone_id = cz.id AND r.status != 'cancelled'
             GROUP BY cz.id, cz.name, cz.total_units
             ORDER BY total_bookings DESC, cz.sort_order ASC"
        )->fetchAll();

        $upcoming = $pdo->query(
            "SELECT r.id, r.reference_code, r.reservation_date, r.time_slot, r.guests_count, r.status, r.preorder_total,
                    u.full_name AS customer_name, u.email AS customer_email, cz.name AS zone_name
             FROM reservations r
             INNER JOIN users u ON u.id = r.user_id
             INNER JOIN cafe_zones cz ON cz.id = r.zone_id
             WHERE r.reservation_date >= '$today' AND r.status IN ('pending', 'confirmed', 'checked_in')
             ORDER BY r.reservation_date ASC, r.created_at ASC
             LIMIT 8"
        )->fetchAll();

        json_response([
            'success'    => true,
            'kpis'       => $kpis,
            'zone_stats' => $zoneStats,
            'upcoming'   => $upcoming,
        ]);
        break;

    case 'users':
        $users = $pdo->query(
            "SELECT u.id, u.full_name, u.email, u.phone, u.role, u.is_verified, u.created_at,
                    COUNT(r.id) AS reservations_count
             FROM users u
             LEFT JOIN reservations r ON r.user_id = u.id
             GROUP BY u.id
             ORDER BY u.role DESC, u.created_at DESC"
        )->fetchAll();
        json_response(['success' => true, 'users' => $users]);
        break;

    case 'zones':
        $zones = $pdo->query('SELECT * FROM cafe_zones ORDER BY sort_order ASC, id ASC')->fetchAll();
        json_response(['success' => true, 'zones' => $zones]);
        break;

    case 'update_zone':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            json_response(['success' => false, 'error' => 'POST required.'], 405);
        }
        $id = (int)($input['id'] ?? 0);
        $name = trim((string)($input['name'] ?? ''));
        $totalUnits = max(1, (int)($input['total_units'] ?? 1));
        $capMin = max(1, (int)($input['capacity_min'] ?? 1));
        $capMax = max($capMin, (int)($input['capacity_max'] ?? 6));
        $fee = max(0, (float)($input['consumable_fee'] ?? 0));
        $isActive = isset($input['is_active']) ? ((int)$input['is_active'] ? 1 : 0) : 1;

        if ($id <= 0 || $name === '') {
            json_response(['success' => false, 'error' => 'Valid zone ID and name required.'], 422);
        }

        $pdo->prepare(
            'UPDATE cafe_zones SET name = ?, total_units = ?, capacity_min = ?, capacity_max = ?, consumable_fee = ?, is_active = ? WHERE id = ?'
        )->execute([$name, $totalUnits, $capMin, $capMax, $fee, $isActive, $id]);

        json_response(['success' => true, 'message' => "Zone \"$name\" updated."]);
        break;

    case 'email_logs':
        $logs = $pdo->query('SELECT * FROM email_logs ORDER BY id DESC LIMIT 50')->fetchAll();
        json_response(['success' => true, 'logs' => $logs]);
        break;

    default:
        json_response(['success' => false, 'error' => 'Unknown admin action.'], 400);
}
