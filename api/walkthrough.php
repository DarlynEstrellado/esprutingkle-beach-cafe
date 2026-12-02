<?php
/**
 * Esprutingkle Beach Cafe - Interactive Virtual Walkthrough & Photo Albums API
 * Scans CUSTOMERS_ALBUM & SCENERY directly from disk even if DB is not yet initialized.
 */

require_once __DIR__ . '/../includes/auth.php';

$stops = [];
try {
    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=%s', DB_HOST, DB_PORT, DB_NAME, DB_CHARSET);
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $sql = 'SELECT ws.*, cz.code AS zone_code, cz.name AS zone_name, cz.capacity_min, cz.capacity_max, cz.consumable_fee, cz.amenities
            FROM walkthrough_stops ws
            LEFT JOIN cafe_zones cz ON cz.id = ws.zone_id
            WHERE ws.is_active = 1
            ORDER BY ws.step_number ASC';
    $stops = $pdo->query($sql)->fetchAll();

    foreach ($stops as &$stop) {
        $stop['id'] = (int)$stop['id'];
        $stop['step_number'] = (int)$stop['step_number'];
        $stop['zone_id'] = $stop['zone_id'] ? (int)$stop['zone_id'] : null;
        $stop['consumable_fee'] = $stop['consumable_fee'] !== null ? (float)$stop['consumable_fee'] : 0.0;
        $stop['hotspots'] = json_decode((string)$stop['hotspots_json'], true) ?: [];
        unset($stop['hotspots_json']);
    }
    unset($stop);
} catch (Throwable $e) {
    // Fallback to static seed stops so Walkthrough & Gallery always display
    $seed = require __DIR__ . '/../database/seed_data.php';
    foreach ($seed['walkthrough_stops'] as $st) {
        $stops[] = [
            'id'              => $st['step_number'],
            'step_number'     => $st['step_number'],
            'title'           => $st['title'],
            'subtitle'        => $st['subtitle'],
            'story'           => $st['story'],
            'vibe_tag'        => $st['vibe_tag'],
            'best_time'       => $st['best_time'],
            'image_path'      => $st['image_path'],
            'secondary_image' => $st['secondary_image'],
            'zone_id'         => null,
            'zone_name'       => $st['title'],
            'capacity_min'    => 2,
            'capacity_max'    => 8,
            'consumable_fee'  => 0.0,
            'hotspots'        => $st['hotspots'],
        ];
    }
}

$baseDir = realpath(__DIR__ . '/..');
$allowedExts = ['jpg', 'jpeg', 'png', 'webp', 'avif'];
$scanImages = function (string $relFolder) use ($baseDir, $allowedExts): array {
    $dir = $baseDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relFolder);
    if (!is_dir($dir)) {
        return [];
    }
    $entries = scandir($dir) ?: [];
    $files = [];
    foreach ($entries as $entry) {
        if ($entry === '.' || $entry === '..') continue;
        $ext = strtolower(pathinfo($entry, PATHINFO_EXTENSION));
        if (in_array($ext, $allowedExts, true) && is_file($dir . DIRECTORY_SEPARATOR . $entry)) {
            $files[] = $entry;
        }
    }
    natsort($files);
    $out = [];
    foreach ($files as $name) {
        $out[] = [
            'filename' => $name,
            'path'     => $relFolder . '/' . $name,
        ];
    }
    return $out;
};

json_response([
    'success'         => true,
    'stops'           => $stops,
    'scenery_gallery' => $scanImages('assets/images/SCENERY'),
    'customer_album'  => $scanImages('assets/images/CUSTOMERS_ALBUM'),
]);
