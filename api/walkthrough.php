<?php
/**
 * Esprutingkle Beach Cafe - Interactive Virtual Walkthrough & Photo Albums API
 * Scans CUSTOMERS_ALBUM & SCENERY directly from disk even if DB is not yet initialized.
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/walkthrough_data.php';

$stops = get_walkthrough_stops();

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
