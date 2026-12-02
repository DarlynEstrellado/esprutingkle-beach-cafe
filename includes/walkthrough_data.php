<?php
/**
 * Shared loader for Virtual Walkthrough Stops (DB-backed with guaranteed seed fallback)
 */

function get_walkthrough_stops(): array {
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
        $rows = $pdo->query($sql)->fetchAll();

        foreach ($rows as $stop) {
            $stop['id'] = (int)$stop['id'];
            $stop['step_number'] = (int)$stop['step_number'];
            $stop['zone_id'] = !empty($stop['zone_id']) ? (int)$stop['zone_id'] : null;
            $stop['capacity_min'] = $stop['capacity_min'] !== null ? (int)$stop['capacity_min'] : null;
            $stop['capacity_max'] = $stop['capacity_max'] !== null ? (int)$stop['capacity_max'] : null;
            $stop['consumable_fee'] = $stop['consumable_fee'] !== null ? (float)$stop['consumable_fee'] : 0.0;
            $stop['hotspots'] = json_decode((string)($stop['hotspots_json'] ?? ''), true) ?: [];
            unset($stop['hotspots_json']);
            $stops[] = $stop;
        }
    } catch (Throwable $e) {
        $stops = [];
    }

    if (empty($stops)) {
        $seed = require __DIR__ . '/../database/seed_data.php';
        $zonesByCode = [];
        foreach ($seed['zones'] as $idx => $z) {
            $z['id'] = $idx + 1;
            $zonesByCode[$z['code']] = $z;
        }
        foreach ($seed['walkthrough_stops'] as $st) {
            $z = isset($st['zone_code'], $zonesByCode[$st['zone_code']]) ? $zonesByCode[$st['zone_code']] : null;
            $stops[] = [
                'id'              => (int)$st['step_number'],
                'step_number'     => (int)$st['step_number'],
                'title'           => $st['title'],
                'subtitle'        => $st['subtitle'],
                'story'           => $st['story'],
                'vibe_tag'        => $st['vibe_tag'],
                'best_time'       => $st['best_time'],
                'image_path'      => $st['image_path'],
                'secondary_image' => $st['secondary_image'],
                'zone_id'         => $z ? (int)$z['id'] : null,
                'zone_code'       => $z ? $z['code'] : null,
                'zone_name'       => $z ? $z['name'] : $st['title'],
                'capacity_min'    => $z ? (int)$z['capacity_min'] : 2,
                'capacity_max'    => $z ? (int)$z['capacity_max'] : 8,
                'consumable_fee'  => $z ? (float)$z['consumable_fee'] : 0.0,
                'hotspots'        => $st['hotspots'] ?? [],
            ];
        }
    }

    return $stops;
}
