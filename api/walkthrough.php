<?php
/**
 * Esprutingkle Beach Cafe - Interactive Virtual Walkthrough & Photo Albums API
 */

require_once __DIR__ . '/../includes/auth.php';

$pdo = Database::getConnection();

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

// Deduplicated case-insensitive scanner for SCENERY and CUSTOMERS_ALBUM images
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
