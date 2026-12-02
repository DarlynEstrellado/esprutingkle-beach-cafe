<?php
/**
 * Esprutingkle Beach Cafe - Admin Analytics, Customers, Zones, Photo Albums & Email Outbox API
 */

require_once __DIR__ . '/../includes/auth.php';

require_admin_api();
$action = $_GET['action'] ?? ($_POST['action'] ?? 'dashboard');
$isMultipart = !empty($_FILES) || (isset($_SERVER['CONTENT_TYPE']) && str_contains(strtolower($_SERVER['CONTENT_TYPE']), 'multipart/form-data'));
$input = $isMultipart ? $_POST : get_json_input();
if (isset($input['action'])) {
    $action = $input['action'];
}

$pdo = Database::getConnection();

function scan_album_dir(string $relFolder): array {
    $baseDir = realpath(__DIR__ . '/..');
    $dir = $baseDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relFolder);
    if (!is_dir($dir)) {
        return [];
    }
    $allowed = ['jpg', 'jpeg', 'png', 'webp', 'avif'];
    $entries = scandir($dir) ?: [];
    $files = [];
    foreach ($entries as $entry) {
        if ($entry === '.' || $entry === '..') continue;
        $full = $dir . DIRECTORY_SEPARATOR . $entry;
        $ext = strtolower(pathinfo($entry, PATHINFO_EXTENSION));
        if (is_file($full) && in_array($ext, $allowed, true)) {
            $files[] = [
                'filename' => $entry,
                'path'     => $relFolder . '/' . $entry,
                'size_kb'  => round(filesize($full) / 1024, 1),
                'modified' => date('Y-m-d H:i', filemtime($full)),
            ];
        }
    }
    usort($files, fn($a, $b) => strnatcasecmp($b['modified'] . $b['filename'], $a['modified'] . $a['filename']));
    return $files;
}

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
            'album_photos_count'     => count(scan_album_dir('assets/images/CUSTOMERS_ALBUM')) + count(scan_album_dir('assets/images/SCENERY')),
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

    case 'gallery_list':
        json_response([
            'success'         => true,
            'customers_album' => scan_album_dir('assets/images/CUSTOMERS_ALBUM'),
            'scenery_album'   => scan_album_dir('assets/images/SCENERY'),
        ]);
        break;

    case 'upload_album_photo':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            json_response(['success' => false, 'error' => 'POST required.'], 405);
        }

        $album = trim((string)($input['album'] ?? 'customers'));
        $albumMap = [
            'customers' => ['rel' => 'assets/images/CUSTOMERS_ALBUM', 'prefix' => 'CUSTOMER'],
            'scenery'   => ['rel' => 'assets/images/SCENERY', 'prefix' => 'SCENERY'],
        ];
        if (!isset($albumMap[$album])) {
            json_response(['success' => false, 'error' => 'Invalid album selected.'], 422);
        }

        if (empty($_FILES['photos'])) {
            json_response(['success' => false, 'error' => 'Please choose at least one photo to upload.'], 422);
        }

        // Normalize single or multi-file upload array
        $files = $_FILES['photos'];
        $fileList = [];
        if (is_array($files['name'])) {
            $count = count($files['name']);
            for ($i = 0; $i < $count; $i++) {
                $fileList[] = [
                    'name'     => $files['name'][$i],
                    'tmp_name' => $files['tmp_name'][$i],
                    'error'    => $files['error'][$i],
                    'size'     => $files['size'][$i],
                ];
            }
        } else {
            $fileList[] = $files;
        }

        $mimeToExt = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
            'image/avif' => 'avif',
        ];

        $relDir = $albumMap[$album]['rel'];
        $prefix = $albumMap[$album]['prefix'];
        $absDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relDir);
        if (!is_dir($absDir) && !mkdir($absDir, 0775, true)) {
            json_response(['success' => false, 'error' => 'Could not access album folder on server.'], 500);
        }

        $uploaded = [];
        $errors = [];
        $finfo = finfo_open(FILEINFO_MIME_TYPE);

        foreach ($fileList as $f) {
            if ($f['error'] === UPLOAD_ERR_NO_FILE) continue;
            if ($f['error'] !== UPLOAD_ERR_OK) {
                $errors[] = $f['name'] . ': upload error';
                continue;
            }
            if ($f['size'] > 12 * 1024 * 1024) {
                $errors[] = $f['name'] . ': exceeds 12 MB limit';
                continue;
            }
            $mime = finfo_file($finfo, $f['tmp_name']);
            if (!isset($mimeToExt[$mime])) {
                $errors[] = $f['name'] . ': invalid image type (JPG, PNG, WEBP, AVIF only)';
                continue;
            }
            $ext = $mimeToExt[$mime];
            $newName = $prefix . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
            $dest = $absDir . DIRECTORY_SEPARATOR . $newName;

            if (move_uploaded_file($f['tmp_name'], $dest)) {
                $uploaded[] = [
                    'filename' => $newName,
                    'path'     => $relDir . '/' . $newName,
                ];
            } else {
                $errors[] = $f['name'] . ': failed to save file';
            }
        }
        finfo_close($finfo);

        if (empty($uploaded)) {
            json_response([
                'success' => false,
                'error'   => 'No photos were uploaded. ' . implode('; ', $errors),
            ], 422);
        }

        $label = $album === 'customers' ? 'Customers Album' : 'Beachfront Scenery';
        json_response([
            'success'  => true,
            'message'  => count($uploaded) . " photo(s) added to $label! They are now live on the Gallery page.",
            'uploaded' => $uploaded,
            'warnings' => $errors,
        ], 201);
        break;

    case 'delete_album_photo':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            json_response(['success' => false, 'error' => 'POST required.'], 405);
        }
        $album = trim((string)($input['album'] ?? ''));
        $filename = basename((string)($input['filename'] ?? ''));

        $albumMap = [
            'customers' => 'assets/images/CUSTOMERS_ALBUM',
            'scenery'   => 'assets/images/SCENERY',
        ];
        if (!isset($albumMap[$album]) || $filename === '') {
            json_response(['success' => false, 'error' => 'Invalid album or filename.'], 422);
        }

        $baseDir = realpath(dirname(__DIR__) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $albumMap[$album]));
        $target = $baseDir ? realpath($baseDir . DIRECTORY_SEPARATOR . $filename) : false;

        if (!$baseDir || !$target || !str_starts_with($target, $baseDir . DIRECTORY_SEPARATOR) || !is_file($target)) {
            json_response(['success' => false, 'error' => 'Photo not found.'], 404);
        }

        if (!@unlink($target)) {
            json_response(['success' => false, 'error' => 'Could not delete photo from disk.'], 500);
        }

        json_response(['success' => true, 'message' => "Deleted \"$filename\" from album."]);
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
