<?php
$pageTitle = 'Full Cafe Menu';
$activeNav = 'menu';
require __DIR__ . '/includes/header.php';
?>

<main class="section" style="padding-top:112px;min-height:calc(100vh - 140px);">
    <div class="container">
        <div class="section-header">
            <div>
                <span class="section-tag">Esprutingkle Cafe Menu</span>
                <h1 class="section-title">All 22 Authentic Menu Categories</h1>
                <p class="section-subtitle">
                    Browse every dish, coffee, shake, and drink from our menu boards. Add favorites to your Pre-Order Bag, then proceed to Reserve Now.
                </p>
            </div>
            <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
                <input type="search" id="menuSearchInput" class="search-input" placeholder="Search dishes, coffee, shakes, sisig...">
                <a href="reserve.php" class="btn btn-lagoon">Checkout Pre-Order →</a>
            </div>
        </div>

        <div class="menu-toolbar">
            <div class="filter-pills" id="menuGroupPills">
                <button type="button" class="pill-btn active" data-group="all">All Menu</button>
                <button type="button" class="pill-btn" data-group="food">Food & Grill</button>
                <button type="button" class="pill-btn" data-group="drinks">Coffee, Shakes & Bar</button>
                <button type="button" class="pill-btn" data-group="desserts">Desserts</button>
                <button type="button" class="pill-btn" data-group="bestsellers">★ Bestsellers</button>
            </div>
            <div style="font-size:0.86rem;color:var(--text-muted);" id="menuCountLabel">Loading menu...</div>
        </div>

        <!-- Category Visual Cards Strip (All 22 ESPRUTINGKLE_MENU photos) -->
        <div class="category-strip" id="categoryStrip"></div>

        <!-- Menu Items Grid -->
        <div class="menu-grid" id="menuGrid"></div>
    </div>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
