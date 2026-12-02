<?php
/**
 * Esprutingkle Beach Cafe - Database Auto-Installer & Seeder
 * Run via browser (http://localhost/esprutingkle-beach-cafe/setup.php) or CLI (`php setup.php`)
 */

require_once __DIR__ . '/config/db.php';

$isCli = (PHP_SAPI === 'cli');
$messages = [];
$hasError = false;

try {
    // 1. Connect to MySQL server & run schema.sql
    $serverPdo = Database::getServerConnection();
    $schemaSql = file_get_contents(__DIR__ . '/database/schema.sql');
    if ($schemaSql === false) {
        throw new RuntimeException('Could not read database/schema.sql');
    }

    // Replace default DB name if overridden via config
    $schemaSql = str_replace('`esprutingkle_cafe`', '`' . DB_NAME . '`', $schemaSql);

    // Strip full-line SQL comments before splitting into executable statements
    $schemaSql = preg_replace('/^\s*--.*$/m', '', $schemaSql);
    $statements = array_filter(
        array_map('trim', preg_split('/;\s*(\r?\n|$)/', $schemaSql)),
        fn($s) => $s !== ''
    );

    foreach ($statements as $sql) {
        $serverPdo->exec($sql);
    }
    $messages[] = 'Database `' . DB_NAME . '` and all 8 tables created/verified successfully.';

    // 2. Connect to target database & seed data idempotently
    $pdo = Database::getConnection();
    $seed = require __DIR__ . '/database/seed_data.php';

    // Seed Users
    $userStmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
    $insertUser = $pdo->prepare(
        'INSERT INTO users (full_name, email, phone, password_hash, role, is_verified) VALUES (?, ?, ?, ?, ?, ?)'
    );
    $usersAdded = 0;
    foreach ($seed['users'] as $u) {
        $userStmt->execute([$u['email']]);
        if (!$userStmt->fetch()) {
            $insertUser->execute([
                $u['full_name'],
                $u['email'],
                $u['phone'],
                password_hash($u['password'], PASSWORD_DEFAULT),
                $u['role'],
                $u['is_verified'],
            ]);
            $usersAdded++;
        }
    }
    $messages[] = "Users checked/seeded ($usersAdded new accounts added).";

    // Seed Cafe Zones
    $zoneMap = [];
    $zoneCheck = $pdo->prepare('SELECT id FROM cafe_zones WHERE code = ?');
    $insertZone = $pdo->prepare(
        'INSERT INTO cafe_zones (code, name, tagline, description, capacity_min, capacity_max, total_units, consumable_fee, amenities, image_path, sort_order)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $zonesAdded = 0;
    foreach ($seed['zones'] as $z) {
        $zoneCheck->execute([$z['code']]);
        $row = $zoneCheck->fetch();
        if (!$row) {
            $insertZone->execute([
                $z['code'],
                $z['name'],
                $z['tagline'],
                $z['description'],
                $z['capacity_min'],
                $z['capacity_max'],
                $z['total_units'],
                $z['consumable_fee'],
                $z['amenities'],
                $z['image_path'],
                $z['sort_order'],
            ]);
            $zoneMap[$z['code']] = (int)$pdo->lastInsertId();
            $zonesAdded++;
        } else {
            $zoneMap[$z['code']] = (int)$row['id'];
        }
    }
    $messages[] = "Bookable cafe zones checked/seeded ($zonesAdded new zones added).";

    // Seed Virtual Walkthrough Stops
    $stopCheck = $pdo->prepare('SELECT id FROM walkthrough_stops WHERE step_number = ?');
    $insertStop = $pdo->prepare(
        'INSERT INTO walkthrough_stops (step_number, title, subtitle, story, vibe_tag, best_time, image_path, secondary_image, zone_id, hotspots_json)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stopsAdded = 0;
    foreach ($seed['walkthrough_stops'] as $st) {
        $stopCheck->execute([$st['step_number']]);
        if (!$stopCheck->fetch()) {
            $insertStop->execute([
                $st['step_number'],
                $st['title'],
                $st['subtitle'],
                $st['story'],
                $st['vibe_tag'],
                $st['best_time'],
                $st['image_path'],
                $st['secondary_image'],
                $zoneMap[$st['zone_code']] ?? null,
                json_encode($st['hotspots'], JSON_UNESCAPED_UNICODE),
            ]);
            $stopsAdded++;
        }
    }
    $messages[] = "Virtual walkthrough stops checked/seeded ($stopsAdded new stops added).";

    // Seed Menu Categories & Items (All 22 categories from ESPRUTINGKLE_MENU)
    $catCheck = $pdo->prepare('SELECT id FROM menu_categories WHERE slug = ?');
    $insertCat = $pdo->prepare(
        'INSERT INTO menu_categories (slug, name, description, image_path, group_type, sort_order)
         VALUES (?, ?, ?, ?, ?, ?)'
    );
    $itemCheck = $pdo->prepare('SELECT id FROM menu_items WHERE category_id = ? AND name = ?');
    $insertItem = $pdo->prepare(
        'INSERT INTO menu_items (category_id, name, description, price, serving_size, image_path, is_bestseller, is_available)
         VALUES (?, ?, ?, ?, ?, ?, ?, 1)'
    );
    $updateItemImg = $pdo->prepare('UPDATE menu_items SET image_path = ? WHERE id = ?');

    $catsAdded = 0;
    $itemsAdded = 0;
    $itemsUpdated = 0;
    $sortOrder = 1;
    foreach ($seed['menu_categories'] as $cat) {
        $catCheck->execute([$cat['slug']]);
        $catRow = $catCheck->fetch();
        if (!$catRow) {
            $insertCat->execute([
                $cat['slug'],
                $cat['name'],
                $cat['description'],
                $cat['image_path'],
                $cat['group_type'],
                $sortOrder,
            ]);
            $catId = (int)$pdo->lastInsertId();
            $catsAdded++;
        } else {
            $catId = (int)$catRow['id'];
        }
        $sortOrder++;

        foreach ($cat['items'] as $it) {
            $itemImg = $it['image_path'] ?? $cat['image_path'];
            $itemCheck->execute([$catId, $it['name']]);
            $existingItem = $itemCheck->fetch();
            if (!$existingItem) {
                $insertItem->execute([
                    $catId,
                    $it['name'],
                    $it['description'],
                    $it['price'],
                    $it['serving_size'],
                    $itemImg,
                    $it['is_bestseller'],
                ]);
                $itemsAdded++;
            } else {
                $updateItemImg->execute([$itemImg, (int)$existingItem['id']]);
                $itemsUpdated++;
            }
        }
    }
    $messages[] = "Menu synced: $catsAdded new categories, $itemsAdded new items added, and $itemsUpdated existing item photos updated.";

    // Seed 1 sample reservation if table is empty so Admin & Customer portals look alive immediately
    $resCount = (int)$pdo->query('SELECT COUNT(*) FROM reservations')->fetchColumn();
    if ($resCount === 0) {
        $guestId = (int)$pdo->query("SELECT id FROM users WHERE email = 'guest.antique@gmail.com'")->fetchColumn();
        $loftId = $zoneMap['BAMBOO-LOFT'] ?? 1;
        $sampleDate = date('Y-m-d', strtotime('+2 days'));
        $ref = 'ESP-' . date('Y') . '-1001';
        $insRes = $pdo->prepare(
            "INSERT INTO reservations (reference_code, user_id, zone_id, reservation_date, time_slot, guests_count, occasion, contact_phone, special_requests, preorder_total, status, admin_notes)
             VALUES (?, ?, ?, ?, '5:00 PM - 7:00 PM (Sunset)', 4, 'Sunset Hangout', '09171234567', 'Requesting sunset-facing loft near the shore.', 585.00, 'confirmed', 'Reserved Loft #2 overlooking the coastline. See you!')"
        );
        $insRes->execute([$ref, $guestId, $loftId, $sampleDate]);
        $resId = (int)$pdo->lastInsertId();

        $sampleItems = $pdo->query("SELECT id, name, price FROM menu_items WHERE name IN ('Sizzling Pork Sisig', 'Iced Spanish Latte')")->fetchAll();
        $insItem = $pdo->prepare('INSERT INTO reservation_items (reservation_id, menu_item_id, item_name, unit_price, quantity, subtotal) VALUES (?, ?, ?, ?, ?, ?)');
        $total = 0;
        foreach ($sampleItems as $si) {
            $qty = str_contains($si['name'], 'Latte') ? 2 : 1;
            $sub = (float)$si['price'] * $qty;
            $total += $sub;
            $insItem->execute([$resId, $si['id'], $si['name'], $si['price'], $qty, $sub]);
        }
        $pdo->prepare('UPDATE reservations SET preorder_total = ? WHERE id = ?')->execute([$total, $resId]);
        $messages[] = "Sample confirmed sunset reservation ($ref) created for demo preview.";
    }
} catch (Throwable $e) {
    $hasError = true;
    $messages[] = 'ERROR: ' . $e->getMessage();
}

if ($isCli) {
    foreach ($messages as $m) {
        echo ($hasError ? '[!] ' : '[OK] ') . $m . PHP_EOL;
    }
    exit($hasError ? 1 : 0);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Setup — <?= htmlspecialchars(APP_NAME) ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="auth-body">
    <div class="auth-card" style="max-width:680px;margin:48px auto;">
        <div class="auth-brand">
            <span class="brand-badge">MYSQL INSTALLER</span>
            <h1>Esprutingkle Beach Cafe</h1>
            <p><?= htmlspecialchars(APP_LOCATION) ?></p>
        </div>

        <div class="alert <?= $hasError ? 'alert-error' : 'alert-success' ?>">
            <strong><?= $hasError ? 'Setup Encountered an Error' : 'Database Setup Complete!' ?></strong>
        </div>

        <ul style="list-style:none;padding:0;margin:16px 0;display:flex;flex-direction:column;gap:8px;">
            <?php foreach ($messages as $m): ?>
                <li style="padding:10px 14px;background:rgba(255,255,255,0.06);border-radius:10px;font-size:0.93rem;">
                    <?= htmlspecialchars($m) ?>
                </li>
            <?php endforeach; ?>
        </ul>

        <?php if (!$hasError): ?>
            <div style="background:rgba(244,162,97,0.12);border:1px solid rgba(244,162,97,0.35);border-radius:12px;padding:16px;margin:18px 0;">
                <h3 style="margin:0 0 10px;color:#f4a261;">Default Accounts (Verified Gmail Ready)</h3>
                <p style="margin:4px 0;font-size:0.92rem;"><strong>Admin:</strong> <code>esprutingkle.admin@gmail.com</code> / <code>Admin@1234</code></p>
                <p style="margin:4px 0;font-size:0.92rem;"><strong>Demo Customer:</strong> <code>guest.antique@gmail.com</code> / <code>Guest@1234</code></p>
                <p style="margin:8px 0 0;font-size:0.84rem;opacity:0.85;">You can also sign up with any <code>@gmail.com</code> address to test the 6-digit email verification code flow.</p>
            </div>
            <div style="display:flex;gap:12px;flex-wrap:wrap;margin-top:20px;">
                <a href="index.php" class="btn btn-primary">Open Landing Page</a>
                <a href="auth.php" class="btn btn-outline">Login / Sign Up</a>
                <a href="admin.php" class="btn btn-outline">Admin Dashboard</a>
            </div>
        <?php else: ?>
            <div style="background:rgba(231,111,81,0.12);border:1px solid rgba(231,111,81,0.35);border-radius:12px;padding:16px;margin:18px 0;font-size:0.9rem;">
                <strong>Troubleshooting:</strong>
                <ol style="margin:8px 0 0 18px;line-height:1.6;">
                    <li>Open <strong>XAMPP Control Panel</strong> or <strong>Laragon</strong> and start <strong>MySQL / MariaDB</strong>.</li>
                    <li>Verify database credentials in <code>config/config.php</code> (default: host <code>127.0.0.1</code>, user <code>root</code>, empty password).</li>
                    <li>Refresh this page to complete initialization.</li>
                </ol>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
