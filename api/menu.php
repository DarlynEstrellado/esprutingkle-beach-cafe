<?php
/**
 * Esprutingkle Beach Cafe - Menu Categories & Items REST API
 * Supports Admin Menu CRUD with real dish photo uploads and new category creation.
 */

require_once __DIR__ . '/../includes/auth.php';

$action = $_GET['action'] ?? ($_POST['action'] ?? 'list');
$isMultipart = !empty($_FILES) || (isset($_SERVER['CONTENT_TYPE']) && str_contains(strtolower($_SERVER['CONTENT_TYPE']), 'multipart/form-data'));
$input = $isMultipart ? $_POST : get_json_input();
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
    if ($action !== 'list') {
        json_response(['success' => false, 'error' => 'Database not connected yet. Add MySQL on Railway and open /setup.php.'], 500);
    }
}

/**
 * Validate and save an uploaded menu/category image into assets/images/ESPRUTINGKLE_MENU/CUSTOM/
 */
function save_uploaded_menu_image(string $fieldName, string $prefix = 'MENU'): ?string {
    if (empty($_FILES[$fieldName]) || $_FILES[$fieldName]['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    $file = $_FILES[$fieldName];
    if ($file['error'] !== UPLOAD_ERR_OK) {
        json_response(['success' => false, 'error' => 'Image upload failed (error code ' . $file['error'] . ').'], 400);
    }
    if ($file['size'] > 10 * 1024 * 1024) {
        json_response(['success' => false, 'error' => 'Image is too large. Maximum allowed size is 10 MB.'], 422);
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    $mimeToExt = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        'image/avif' => 'avif',
    ];
    if (!isset($mimeToExt[$mime])) {
        json_response(['success' => false, 'error' => 'Unsupported image format. Please upload JPG, PNG, WEBP, or AVIF.'], 422);
    }

    $ext = $mimeToExt[$mime];
    $relDir = 'assets/images/ESPRUTINGKLE_MENU/CUSTOM';
    $absDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relDir);
    if (!is_dir($absDir) && !mkdir($absDir, 0775, true)) {
        json_response(['success' => false, 'error' => 'Could not create upload folder on server.'], 500);
    }

    $safePrefix = preg_replace('/[^A-Z0-9_]/', '', strtoupper($prefix)) ?: 'MENU';
    $filename = $safePrefix . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
    $dest = $absDir . DIRECTORY_SEPARATOR . $filename;

    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        json_response(['success' => false, 'error' => 'Failed to save uploaded image.'], 500);
    }

    return $relDir . '/' . $filename;
}

switch ($action) {
    case 'list':
        if (!$pdo) {
            // Read-only fallback from seed_data.php so Menu always displays even before MySQL is linked
            $seed = require __DIR__ . '/../database/seed_data.php';
            $categories = [];
            $items = [];
            $cid = 1;
            $iid = 1;
            foreach ($seed['menu_categories'] as $c) {
                $categories[] = [
                    'id'          => $cid,
                    'slug'        => $c['slug'],
                    'name'        => $c['name'],
                    'description' => $c['description'],
                    'image_path'  => $c['image_path'],
                    'group_type'  => $c['group_type'],
                    'sort_order'  => $cid,
                    'is_active'   => 1,
                ];
                foreach ($c['items'] as $it) {
                    $items[] = [
                        'id'            => $iid++,
                        'category_id'   => $cid,
                        'category_slug' => $c['slug'],
                        'category_name' => $c['name'],
                        'group_type'    => $c['group_type'],
                        'name'          => $it['name'],
                        'description'   => $it['description'],
                        'price'         => (float)$it['price'],
                        'serving_size'  => $it['serving_size'],
                        'image_path'    => $it['image_path'] ?? $c['image_path'],
                        'is_bestseller' => (int)$it['is_bestseller'],
                        'is_available'  => 1,
                    ];
                }
                $cid++;
            }
            json_response(['success' => true, 'categories' => $categories, 'items' => $items, 'total' => count($items)]);
        }

        $includeUnavailable = (($_GET['include_unavailable'] ?? '0') === '1');
        $group = trim((string)($_GET['group'] ?? ''));
        $categorySlug = trim((string)($_GET['category'] ?? ''));
        $search = trim((string)($_GET['search'] ?? ''));

        $catSql = 'SELECT * FROM menu_categories WHERE is_active = 1';
        $catParams = [];
        if (in_array($group, ['food', 'drinks', 'desserts'], true)) {
            $catSql .= ' AND group_type = ?';
            $catParams[] = $group;
        }
        $catSql .= ' ORDER BY sort_order ASC, id ASC';
        $catStmt = $pdo->prepare($catSql);
        $catStmt->execute($catParams);
        $categories = $catStmt->fetchAll();

        $itemSql = 'SELECT mi.*, mc.slug AS category_slug, mc.name AS category_name, mc.group_type, mc.image_path AS category_image
                    FROM menu_items mi
                    INNER JOIN menu_categories mc ON mc.id = mi.category_id
                    WHERE mc.is_active = 1';
        $itemParams = [];

        if (!$includeUnavailable) {
            $itemSql .= ' AND mi.is_available = 1';
        }
        if (in_array($group, ['food', 'drinks', 'desserts'], true)) {
            $itemSql .= ' AND mc.group_type = ?';
            $itemParams[] = $group;
        }
        if ($categorySlug !== '' && $categorySlug !== 'all') {
            $itemSql .= ' AND mc.slug = ?';
            $itemParams[] = $categorySlug;
        }
        if ($search !== '') {
            $itemSql .= ' AND (mi.name LIKE ? OR mi.description LIKE ? OR mc.name LIKE ?)';
            $like = '%' . $search . '%';
            $itemParams[] = $like;
            $itemParams[] = $like;
            $itemParams[] = $like;
        }
        $itemSql .= ' ORDER BY mc.sort_order ASC, mi.is_bestseller DESC, mi.name ASC';

        $itemStmt = $pdo->prepare($itemSql);
        $itemStmt->execute($itemParams);
        $items = $itemStmt->fetchAll();

        foreach ($items as &$it) {
            $it['id'] = (int)$it['id'];
            $it['category_id'] = (int)$it['category_id'];
            $it['price'] = (float)$it['price'];
            $it['is_bestseller'] = (int)$it['is_bestseller'];
            $it['is_available'] = (int)$it['is_available'];
            if (empty($it['image_path'])) {
                $it['image_path'] = $it['category_image'];
            }
        }
        unset($it);

        json_response([
            'success'    => true,
            'categories' => $categories,
            'items'      => $items,
            'total'      => count($items),
        ]);
        break;

    case 'create_category':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            json_response(['success' => false, 'error' => 'POST required.'], 405);
        }
        require_admin_api();

        $name = trim((string)($input['name'] ?? ''));
        $description = trim((string)($input['description'] ?? ''));
        $groupType = trim((string)($input['group_type'] ?? 'food'));
        if (!in_array($groupType, ['food', 'drinks', 'desserts'], true)) {
            $groupType = 'food';
        }
        if (mb_strlen($name) < 2) {
            json_response(['success' => false, 'error' => 'Please enter a category name.'], 422);
        }

        $slug = strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '-', $name), '-'));
        if ($slug === '') {
            $slug = 'cat-' . time();
        }
        $chk = $pdo->prepare('SELECT id FROM menu_categories WHERE slug = ?');
        $chk->execute([$slug]);
        if ($chk->fetch()) {
            $slug .= '-' . random_int(10, 99);
        }

        $uploadedImg = save_uploaded_menu_image('image', 'CAT');
        $imagePath = $uploadedImg ?: 'assets/images/ESPRUTINGKLE_MENU/SHORT_ORDERS.webp';
        $maxSort = (int)$pdo->query('SELECT COALESCE(MAX(sort_order), 0) FROM menu_categories')->fetchColumn();

        $stmt = $pdo->prepare(
            'INSERT INTO menu_categories (slug, name, description, image_path, group_type, sort_order, is_active)
             VALUES (?, ?, ?, ?, ?, ?, 1)'
        );
        $stmt->execute([$slug, $name, $description ?: null, $imagePath, $groupType, $maxSort + 1]);

        json_response([
            'success' => true,
            'message' => "New menu category \"$name\" created!",
            'id'      => (int)$pdo->lastInsertId(),
        ], 201);
        break;

    case 'create_item':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            json_response(['success' => false, 'error' => 'POST required.'], 405);
        }
        require_admin_api();

        $categoryId = (int)($input['category_id'] ?? 0);
        $name = trim((string)($input['name'] ?? ''));
        $description = trim((string)($input['description'] ?? ''));
        $price = (float)($input['price'] ?? 0);
        $servingSize = trim((string)($input['serving_size'] ?? 'Solo'));
        $isBestseller = !empty($input['is_bestseller']) && $input['is_bestseller'] !== '0' ? 1 : 0;
        $isAvailable = isset($input['is_available']) ? ((int)$input['is_available'] ? 1 : 0) : 1;

        if ($categoryId <= 0 || $name === '' || $price <= 0) {
            json_response(['success' => false, 'error' => 'Category, item name, and a valid price (> 0) are required.'], 422);
        }

        $catStmt = $pdo->prepare('SELECT image_path FROM menu_categories WHERE id = ?');
        $catStmt->execute([$categoryId]);
        $cat = $catStmt->fetch();
        if (!$cat) {
            json_response(['success' => false, 'error' => 'Selected menu category does not exist.'], 404);
        }

        $uploadedImg = save_uploaded_menu_image('image', 'DISH');
        $imagePath = $uploadedImg ?: $cat['image_path'];

        $stmt = $pdo->prepare(
            'INSERT INTO menu_items (category_id, name, description, price, serving_size, image_path, is_bestseller, is_available)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$categoryId, $name, $description, $price, $servingSize ?: 'Solo', $imagePath, $isBestseller, $isAvailable]);

        json_response([
            'success'    => true,
            'message'    => "New menu item \"$name\" added successfully!",
            'id'         => (int)$pdo->lastInsertId(),
            'image_path' => $imagePath,
        ], 201);
        break;

    case 'update_item':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            json_response(['success' => false, 'error' => 'POST required.'], 405);
        }
        require_admin_api();

        $id = (int)($input['id'] ?? 0);
        $categoryId = (int)($input['category_id'] ?? 0);
        $name = trim((string)($input['name'] ?? ''));
        $description = trim((string)($input['description'] ?? ''));
        $price = (float)($input['price'] ?? 0);
        $servingSize = trim((string)($input['serving_size'] ?? 'Solo'));
        $isBestseller = !empty($input['is_bestseller']) && $input['is_bestseller'] !== '0' ? 1 : 0;
        $isAvailable = isset($input['is_available']) ? ((int)$input['is_available'] ? 1 : 0) : 1;

        if ($id <= 0 || $categoryId <= 0 || $name === '' || $price <= 0) {
            json_response(['success' => false, 'error' => 'Valid item ID, category, name, and price are required.'], 422);
        }

        $existingStmt = $pdo->prepare('SELECT image_path FROM menu_items WHERE id = ?');
        $existingStmt->execute([$id]);
        $existing = $existingStmt->fetch();
        if (!$existing) {
            json_response(['success' => false, 'error' => 'Menu item not found.'], 404);
        }

        $catStmt = $pdo->prepare('SELECT image_path FROM menu_categories WHERE id = ?');
        $catStmt->execute([$categoryId]);
        $cat = $catStmt->fetch();
        if (!$cat) {
            json_response(['success' => false, 'error' => 'Category not found.'], 404);
        }

        // Preserve existing individual dish photo unless admin uploaded a new photo
        $uploadedImg = save_uploaded_menu_image('image', 'DISH');
        $imagePath = $uploadedImg ?: ($existing['image_path'] ?: $cat['image_path']);

        $stmt = $pdo->prepare(
            'UPDATE menu_items
             SET category_id = ?, name = ?, description = ?, price = ?, serving_size = ?, image_path = ?, is_bestseller = ?, is_available = ?
             WHERE id = ?'
        );
        $stmt->execute([$categoryId, $name, $description, $price, $servingSize ?: 'Solo', $imagePath, $isBestseller, $isAvailable, $id]);

        json_response(['success' => true, 'message' => "Menu item \"$name\" updated.", 'image_path' => $imagePath]);
        break;

    case 'toggle_item':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            json_response(['success' => false, 'error' => 'POST required.'], 405);
        }
        require_admin_api();

        $id = (int)($input['id'] ?? 0);
        if ($id <= 0) {
            json_response(['success' => false, 'error' => 'Invalid item ID.'], 422);
        }

        $pdo->prepare('UPDATE menu_items SET is_available = IF(is_available = 1, 0, 1) WHERE id = ?')->execute([$id]);
        $newState = (int)$pdo->query("SELECT is_available FROM menu_items WHERE id = $id")->fetchColumn();
        json_response([
            'success'      => true,
            'is_available' => $newState,
            'message'      => $newState ? 'Item marked as Available.' : 'Item marked as Sold Out.',
        ]);
        break;

    case 'delete_item':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            json_response(['success' => false, 'error' => 'POST required.'], 405);
        }
        require_admin_api();

        $id = (int)($input['id'] ?? 0);
        if ($id <= 0) {
            json_response(['success' => false, 'error' => 'Invalid item ID.'], 422);
        }
        $pdo->prepare('DELETE FROM menu_items WHERE id = ?')->execute([$id]);
        json_response(['success' => true, 'message' => 'Menu item deleted.']);
        break;

    default:
        json_response(['success' => false, 'error' => 'Unknown menu action.'], 400);
}
