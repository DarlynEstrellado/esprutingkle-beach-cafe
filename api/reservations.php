<?php
/**
 * Esprutingkle Beach Cafe - Reservations, Zone Availability & Pre-Order API
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/mailer.php';
require_once __DIR__ . '/../includes/notifications.php';

$action = $_GET['action'] ?? ($_POST['action'] ?? 'zones');
$input = get_json_input();
if (isset($input['action'])) {
    $action = $input['action'];
}

$pdo = null;
try {
    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=%s', DB_HOST, DB_PORT, DB_NAME, DB_CHARSET);
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (Throwable $e) {
    if (!in_array($action, ['zones', 'availability'], true)) {
        json_response(['success' => false, 'error' => 'Database not connected yet. Add MySQL on Railway and open /setup.php.'], 500);
    }
}

/**
 * Helper: attach pre-ordered items to a list of reservations.
 */
function attach_reservation_items(PDO $pdo, array $reservations): array {
    if (empty($reservations)) {
        return [];
    }
    $ids = array_map(fn($r) => (int)$r['id'], $reservations);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare("SELECT * FROM reservation_items WHERE reservation_id IN ($placeholders) ORDER BY id ASC");
    $stmt->execute($ids);
    $byRes = [];
    foreach ($stmt->fetchAll() as $row) {
        $rid = (int)$row['reservation_id'];
        $row['unit_price'] = (float)$row['unit_price'];
        $row['subtotal'] = (float)$row['subtotal'];
        $row['quantity'] = (int)$row['quantity'];
        $byRes[$rid][] = $row;
    }

    foreach ($reservations as &$r) {
        $rid = (int)$r['id'];
        $r['id'] = $rid;
        $r['guests_count'] = (int)$r['guests_count'];
        $r['preorder_total'] = (float)$r['preorder_total'];
        $r['consumable_fee'] = isset($r['consumable_fee']) ? (float)$r['consumable_fee'] : 0.0;
        $r['total_amount_due'] = max($r['consumable_fee'], $r['preorder_total']);
        $r['items'] = $byRes[$rid] ?? [];
    }
    unset($r);
    return $reservations;
}

switch ($action) {
    case 'zones':
        if (!$pdo) {
            $seed = require __DIR__ . '/../database/seed_data.php';
            $zones = [];
            foreach ($seed['zones'] as $idx => $z) {
                $z['id'] = $idx + 1;
                $zones[] = $z;
            }
            json_response(['success' => true, 'zones' => $zones, 'time_slots' => get_time_slots()]);
        }
        $zones = $pdo->query('SELECT * FROM cafe_zones WHERE is_active = 1 ORDER BY sort_order ASC, id ASC')->fetchAll();
        foreach ($zones as &$z) {
            $z['id'] = (int)$z['id'];
            $z['capacity_min'] = (int)$z['capacity_min'];
            $z['capacity_max'] = (int)$z['capacity_max'];
            $z['total_units'] = (int)$z['total_units'];
            $z['consumable_fee'] = (float)$z['consumable_fee'];
        }
        unset($z);

        json_response([
            'success'    => true,
            'zones'      => $zones,
            'time_slots' => get_time_slots(),
        ]);
        break;

    case 'availability':
        $date = trim((string)($_GET['date'] ?? date('Y-m-d')));
        $timeSlot = trim((string)($_GET['time_slot'] ?? ''));

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            json_response(['success' => false, 'error' => 'Invalid date format (YYYY-MM-DD expected).'], 422);
        }

        if (!$pdo) {
            $seed = require __DIR__ . '/../database/seed_data.php';
            $zones = [];
            foreach ($seed['zones'] as $idx => $z) {
                $z['id'] = $idx + 1;
                $z['booked_units'] = 0;
                $z['remaining_units'] = (int)$z['total_units'];
                $z['available'] = true;
                $zones[] = $z;
            }
            json_response(['success' => true, 'date' => $date, 'time_slot' => $timeSlot, 'zones' => $zones]);
        }

        $zones = $pdo->query('SELECT * FROM cafe_zones WHERE is_active = 1 ORDER BY sort_order ASC')->fetchAll();

        $bookedMap = [];
        if ($timeSlot !== '') {
            $stmt = $pdo->prepare(
                "SELECT zone_id, COUNT(*) AS booked_count
                 FROM reservations
                 WHERE reservation_date = ? AND time_slot = ? AND status IN ('pending', 'confirmed', 'checked_in')
                 GROUP BY zone_id"
            );
            $stmt->execute([$date, $timeSlot]);
            foreach ($stmt->fetchAll() as $row) {
                $bookedMap[(int)$row['zone_id']] = (int)$row['booked_count'];
            }
        }

        foreach ($zones as &$z) {
            $zid = (int)$z['id'];
            $booked = $bookedMap[$zid] ?? 0;
            $remaining = max(0, (int)$z['total_units'] - $booked);
            $z['id'] = $zid;
            $z['total_units'] = (int)$z['total_units'];
            $z['booked_units'] = $booked;
            $z['remaining_units'] = $remaining;
            $z['available'] = $remaining > 0;
            $z['consumable_fee'] = (float)$z['consumable_fee'];
        }
        unset($z);

        json_response([
            'success'   => true,
            'date'      => $date,
            'time_slot' => $timeSlot,
            'zones'     => $zones,
        ]);
        break;

    case 'create':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            json_response(['success' => false, 'error' => 'POST required.'], 405);
        }
        $user = require_auth_api();

        $zoneId = (int)($input['zone_id'] ?? 0);
        $date = trim((string)($input['reservation_date'] ?? ''));
        $timeSlot = trim((string)($input['time_slot'] ?? ''));
        $guests = (int)($input['guests_count'] ?? 2);
        $occasion = trim((string)($input['occasion'] ?? 'Casual Dining'));
        $phone = trim((string)($input['contact_phone'] ?? ($user['phone'] ?? '')));
        $notes = trim((string)($input['special_requests'] ?? ''));
        $preorderItems = is_array($input['items'] ?? null) ? $input['items'] : [];

        if ($zoneId <= 0 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            json_response(['success' => false, 'error' => 'Please select a valid beach zone and reservation date.'], 422);
        }
        if ($date < date('Y-m-d')) {
            json_response(['success' => false, 'error' => 'Reservation date cannot be in the past.'], 422);
        }
        if (!in_array($timeSlot, get_time_slots(), true)) {
            json_response(['success' => false, 'error' => 'Please choose a valid time slot.'], 422);
        }
        if ($phone === '' || !preg_match('/^[0-9+\-\s]{7,20}$/', $phone)) {
            json_response(['success' => false, 'error' => 'Please enter a valid contact mobile number.'], 422);
        }

        // Validate zone & capacity
        $zStmt = $pdo->prepare('SELECT * FROM cafe_zones WHERE id = ? AND is_active = 1');
        $zStmt->execute([$zoneId]);
        $zone = $zStmt->fetch();
        if (!$zone) {
            json_response(['success' => false, 'error' => 'Selected cafe area is not available.'], 404);
        }

        if ($guests < (int)$zone['capacity_min'] || $guests > (int)$zone['capacity_max']) {
            json_response([
                'success' => false,
                'error'   => sprintf(
                    '%s accommodates %d to %d guests. Please adjust your guest count or pick another area.',
                    $zone['name'],
                    (int)$zone['capacity_min'],
                    (int)$zone['capacity_max']
                ),
            ], 422);
        }

        // Check slot availability
        $cStmt = $pdo->prepare(
            "SELECT COUNT(*) FROM reservations
             WHERE zone_id = ? AND reservation_date = ? AND time_slot = ?
               AND status IN ('pending', 'confirmed', 'checked_in')"
        );
        $cStmt->execute([$zoneId, $date, $timeSlot]);
        $bookedCount = (int)$cStmt->fetchColumn();
        if ($bookedCount >= (int)$zone['total_units']) {
            json_response([
                'success' => false,
                'error'   => 'Sorry, all spots in ' . $zone['name'] . ' are fully booked for that date & time slot. Please choose another time or zone.',
            ], 409);
        }

        // Validate optional menu pre-orders
        $validatedItems = [];
        $preorderTotal = 0.0;
        if (!empty($preorderItems)) {
            $mStmt = $pdo->prepare('SELECT id, name, price, is_available FROM menu_items WHERE id = ?');
            foreach ($preorderItems as $pi) {
                $mid = (int)($pi['menu_item_id'] ?? $pi['id'] ?? 0);
                $qty = (int)($pi['quantity'] ?? 0);
                if ($mid <= 0 || $qty <= 0) {
                    continue;
                }
                $qty = min($qty, 30);
                $mStmt->execute([$mid]);
                $item = $mStmt->fetch();
                if ($item && (int)$item['is_available'] === 1) {
                    $price = (float)$item['price'];
                    $sub = $price * $qty;
                    $preorderTotal += $sub;
                    $validatedItems[] = [
                        'menu_item_id' => (int)$item['id'],
                        'item_name'    => $item['name'],
                        'unit_price'   => $price,
                        'quantity'     => $qty,
                        'subtotal'     => $sub,
                    ];
                }
            }
        }

        $pdo->beginTransaction();
        try {
            $refCode = generate_reservation_ref($pdo);
            $ins = $pdo->prepare(
                "INSERT INTO reservations
                 (reference_code, user_id, zone_id, reservation_date, time_slot, guests_count, occasion, contact_phone, special_requests, preorder_total, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')"
            );
            $ins->execute([
                $refCode,
                $user['id'],
                $zoneId,
                $date,
                $timeSlot,
                $guests,
                $occasion ?: 'Casual Dining',
                $phone,
                $notes ?: null,
                $preorderTotal,
            ]);
            $resId = (int)$pdo->lastInsertId();

            if (!empty($validatedItems)) {
                $insItem = $pdo->prepare(
                    'INSERT INTO reservation_items (reservation_id, menu_item_id, item_name, unit_price, quantity, subtotal)
                     VALUES (?, ?, ?, ?, ?, ?)'
                );
                foreach ($validatedItems as $vi) {
                    $insItem->execute([
                        $resId,
                        $vi['menu_item_id'],
                        $vi['item_name'],
                        $vi['unit_price'],
                        $vi['quantity'],
                        $vi['subtotal'],
                    ]);
                }
            }

            // Save user's phone if missing
            if (empty($user['phone'])) {
                $pdo->prepare('UPDATE users SET phone = ? WHERE id = ?')->execute([$phone, $user['id']]);
            }

            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            json_response(['success' => false, 'error' => 'Could not save reservation: ' . $e->getMessage()], 500);
        }

        $consumableFee = (float)$zone['consumable_fee'];
        $totalAmountDue = max($consumableFee, $preorderTotal);

        // Push live in-app notifications to BOTH Admin and Customer
        push_notification(
            $pdo,
            'admin',
            null,
            'New Reservation • ' . $refCode,
            sprintf('%s booked %s (%d pax) for %s, %s. Est. Total: ₱%s', $user['full_name'], $zone['name'], $guests, $date, $timeSlot, number_format($totalAmountDue, 2)),
            'booking',
            $refCode,
            'admin.php'
        );
        push_notification(
            $pdo,
            'customer',
            (int)$user['id'],
            'Reservation Submitted • ' . $refCode,
            sprintf('Your booking for %s on %s (%s) is pending cafe confirmation.', $zone['name'], $date, $timeSlot),
            'booking',
            $refCode,
            'customer.php'
        );

        Mailer::sendReservationNotice($user['email'], $user['full_name'], $refCode, 'pending', [
            'zone_name'        => $zone['name'],
            'reservation_date' => $date,
            'time_slot'        => $timeSlot,
            'guests_count'     => $guests,
            'preorder_total'   => $preorderTotal,
            'consumable_fee'   => $consumableFee,
            'total_amount_due' => $totalAmountDue,
        ]);

        json_response([
            'success'          => true,
            'message'          => "Reservation submitted! Reference code: $refCode. Estimated Total to Pay: ₱" . number_format($totalAmountDue, 2),
            'reference_code'   => $refCode,
            'reservation_id'   => $resId,
            'preorder_total'   => $preorderTotal,
            'consumable_fee'   => $consumableFee,
            'total_amount_due' => $totalAmountDue,
        ], 201);
        break;

    case 'my_reservations':
        $user = require_auth_api();
        $stmt = $pdo->prepare(
            'SELECT r.*, cz.name AS zone_name, cz.code AS zone_code, cz.image_path AS zone_image, cz.consumable_fee
             FROM reservations r
             INNER JOIN cafe_zones cz ON cz.id = r.zone_id
             WHERE r.user_id = ?
             ORDER BY r.reservation_date DESC, r.created_at DESC'
        );
        $stmt->execute([$user['id']]);
        $rows = attach_reservation_items($pdo, $stmt->fetchAll());
        json_response(['success' => true, 'reservations' => $rows]);
        break;

    case 'cancel':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            json_response(['success' => false, 'error' => 'POST required.'], 405);
        }
        $user = require_auth_api();
        $resId = (int)($input['id'] ?? 0);
        if ($resId <= 0) {
            json_response(['success' => false, 'error' => 'Invalid reservation ID.'], 422);
        }

        $stmt = $pdo->prepare(
            'SELECT r.*, cz.name AS zone_name, u.email, u.full_name
             FROM reservations r
             INNER JOIN cafe_zones cz ON cz.id = r.zone_id
             INNER JOIN users u ON u.id = r.user_id
             WHERE r.id = ?'
        );
        $stmt->execute([$resId]);
        $res = $stmt->fetch();
        if (!$res) {
            json_response(['success' => false, 'error' => 'Reservation not found.'], 404);
        }
        if ($user['role'] !== 'admin' && (int)$res['user_id'] !== (int)$user['id']) {
            json_response(['success' => false, 'error' => 'You can only cancel your own reservations.'], 403);
        }
        if (in_array($res['status'], ['completed', 'cancelled'], true)) {
            json_response(['success' => false, 'error' => 'This reservation can no longer be cancelled.'], 400);
        }

        $reason = trim((string)($input['reason'] ?? 'Cancelled by customer'));
        $pdo->prepare("UPDATE reservations SET status = 'cancelled', admin_notes = ? WHERE id = ?")
            ->execute([$reason, $resId]);

        push_notification(
            $pdo,
            'admin',
            null,
            'Reservation Cancelled • ' . $res['reference_code'],
            sprintf('%s cancelled %s on %s (%s).', $res['full_name'], $res['zone_name'], $res['reservation_date'], $res['time_slot']),
            'cancel',
            $res['reference_code'],
            'admin.php'
        );
        push_notification(
            $pdo,
            'customer',
            (int)$res['user_id'],
            'Booking Cancelled • ' . $res['reference_code'],
            sprintf('Your reservation for %s on %s has been cancelled.', $res['zone_name'], $res['reservation_date']),
            'cancel',
            $res['reference_code'],
            'customer.php'
        );

        Mailer::sendReservationNotice($res['email'], $res['full_name'], $res['reference_code'], 'cancelled', [
            'zone_name'        => $res['zone_name'],
            'reservation_date' => $res['reservation_date'],
            'time_slot'        => $res['time_slot'],
            'guests_count'     => $res['guests_count'],
            'admin_notes'      => $reason,
        ]);

        json_response(['success' => true, 'message' => 'Reservation cancelled.']);
        break;

    case 'all':
        require_admin_api();
        $status = trim((string)($_GET['status'] ?? ''));
        $date = trim((string)($_GET['date'] ?? ''));
        $search = trim((string)($_GET['search'] ?? ''));

        $sql = 'SELECT r.*, u.full_name AS customer_name, u.email AS customer_email,
                       cz.name AS zone_name, cz.code AS zone_code, cz.consumable_fee
                FROM reservations r
                INNER JOIN users u ON u.id = r.user_id
                INNER JOIN cafe_zones cz ON cz.id = r.zone_id
                WHERE 1=1';
        $params = [];

        if (in_array($status, ['pending', 'confirmed', 'checked_in', 'completed', 'cancelled'], true)) {
            $sql .= ' AND r.status = ?';
            $params[] = $status;
        }
        if ($date !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            $sql .= ' AND r.reservation_date = ?';
            $params[] = $date;
        }
        if ($search !== '') {
            $sql .= ' AND (r.reference_code LIKE ? OR u.full_name LIKE ? OR u.email LIKE ? OR r.contact_phone LIKE ? OR cz.name LIKE ?)';
            $like = '%' . $search . '%';
            array_push($params, $like, $like, $like, $like, $like);
        }

        $sql .= " ORDER BY FIELD(r.status, 'pending', 'confirmed', 'checked_in', 'completed', 'cancelled'), r.reservation_date ASC, r.created_at DESC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = attach_reservation_items($pdo, $stmt->fetchAll());

        json_response(['success' => true, 'reservations' => $rows]);
        break;

    case 'update_status':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            json_response(['success' => false, 'error' => 'POST required.'], 405);
        }
        require_admin_api();

        $resId = (int)($input['id'] ?? 0);
        $status = trim((string)($input['status'] ?? ''));
        $adminNotes = trim((string)($input['admin_notes'] ?? ''));

        $allowed = ['pending', 'confirmed', 'checked_in', 'completed', 'cancelled'];
        if ($resId <= 0 || !in_array($status, $allowed, true)) {
            json_response(['success' => false, 'error' => 'Invalid reservation ID or status.'], 422);
        }

        $stmt = $pdo->prepare(
            'SELECT r.*, cz.name AS zone_name, u.email, u.full_name
             FROM reservations r
             INNER JOIN cafe_zones cz ON cz.id = r.zone_id
             INNER JOIN users u ON u.id = r.user_id
             WHERE r.id = ?'
        );
        $stmt->execute([$resId]);
        $res = $stmt->fetch();
        if (!$res) {
            json_response(['success' => false, 'error' => 'Reservation not found.'], 404);
        }

        $finalAdminNotes = $adminNotes !== '' ? $adminNotes : $res['admin_notes'];
        $pdo->prepare('UPDATE reservations SET status = ?, admin_notes = ? WHERE id = ?')
            ->execute([$status, $finalAdminNotes, $resId]);

        $statusTitles = [
            'pending'    => 'Reservation Set to Pending',
            'confirmed'  => 'Reservation Confirmed!',
            'checked_in' => 'Welcome! Checked-In at Cafe',
            'completed'  => 'Thank You for Visiting!',
            'cancelled'  => 'Reservation Cancelled',
        ];
        $notifTitle = ($statusTitles[$status] ?? 'Reservation Updated') . ' • ' . $res['reference_code'];
        $notifMsg = sprintf(
            '%s on %s (%s).%s',
            $res['zone_name'],
            $res['reservation_date'],
            $res['time_slot'],
            $finalAdminNotes ? ' Note: ' . $finalAdminNotes : ''
        );
        push_notification(
            $pdo,
            'customer',
            (int)$res['user_id'],
            $notifTitle,
            $notifMsg,
            $status === 'cancelled' ? 'cancel' : 'status',
            $res['reference_code'],
            'customer.php'
        );

        Mailer::sendReservationNotice($res['email'], $res['full_name'], $res['reference_code'], $status, [
            'zone_name'        => $res['zone_name'],
            'reservation_date' => $res['reservation_date'],
            'time_slot'        => $res['time_slot'],
            'guests_count'     => $res['guests_count'],
            'admin_notes'      => $finalAdminNotes,
        ]);

        json_response(['success' => true, 'message' => 'Reservation ' . $res['reference_code'] . ' updated to ' . strtoupper($status) . '.']);
        break;

    default:
        json_response(['success' => false, 'error' => 'Unknown reservation action.'], 400);
}
