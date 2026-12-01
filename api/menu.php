<?php
/**
 * Esprutingkle Beach Cafe - Menu Categories & Items REST API
 */

require_once __DIR__ . '/../includes/auth.php';

$action = $_GET['action'] ?? ($_POST['action'] ?? 'list');
$input = get_json_input();
if (isset($input['action'])) {
    $action = $input['action'];
}

$pdo = Database::getConnection();

switch ($action) {
    case 'list':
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
        $isBestseller = !empty($input['is_bestseller']) ? 1 : 0;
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

        $stmt = $pdo->prepare(
            'INSERT INTO menu_items (category_id, name, description, price, serving_size, image_path, is_bestseller, is_available)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$categoryId, $name, $description, $price, $servingSize ?: 'Solo', $cat['image_path'], $isBestseller, $isAvailable]);

        json_response([
            'success' => true,
            'message' => "Menu item \"$name\" added successfully.",
            'id'      => (int)$pdo->lastInsertId(),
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
        $isBestseller = !empty($input['is_bestseller']) ? 1 : 0;
        $isAvailable = isset($input['is_available']) ? ((int)$input['is_available'] ? 1 : 0) : 1;

        if ($id <= 0 || $categoryId <= 0 || $name === '' || $price <= 0) {
            json_response(['success' => false, 'error' => 'Valid item ID, category, name, and price are required.'], 422);
        }

        $catStmt = $pdo->prepare('SELECT image_path FROM menu_categories WHERE id = ?');
        $catStmt->execute([$categoryId]);
        $cat = $catStmt->fetch();
        if (!$cat) {
            json_response(['success' => false, 'error' => 'Category not found.'], 404);
        }

        $stmt = $pdo->prepare(
            'UPDATE menu_items
             SET category_id = ?, name = ?, description = ?, price = ?, serving_size = ?, image_path = ?, is_bestseller = ?, is_available = ?
             WHERE id = ?'
        );
        $stmt->execute([$categoryId, $name, $description, $price, $servingSize ?: 'Solo', $cat['image_path'], $isBestseller, $isAvailable, $id]);

        json_response(['success' => true, 'message' => "Menu item \"$name\" updated."]);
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
