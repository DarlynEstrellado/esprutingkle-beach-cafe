<?php
$pageTitle = 'Scenery & Customers Gallery';
$activeNav = 'gallery';
require __DIR__ . '/includes/header.php';
?>

<main class="section" style="padding-top:112px;min-height:calc(100vh - 140px);">
    <div class="container">
        <div class="section-header">
            <div>
                <span class="section-tag">Real Cafe Moments</span>
                <h1 class="section-title">Customers Album & Beachfront Scenery</h1>
                <p class="section-subtitle">
                    Browse real guest photos from our <strong>Customers Album</strong> and coastal views of Esprutingkle Beach Cafe in Villavert-Jimenez, Hamtic, Antique. Click any photo to enlarge.
                </p>
            </div>
            <div class="filter-pills">
                <button type="button" class="pill-btn active" id="galAllBtn">All Photos</button>
                <button type="button" class="pill-btn" id="galCustomersBtn">Customers Album (8)</button>
                <button type="button" class="pill-btn" id="galSceneryBtn">Beachfront Scenery (22)</button>
            </div>
        </div>

        <!-- Customers Album Section (CUSTOMERS_ALBUM) -->
        <section id="customersGallerySection" style="margin-bottom:48px;">
            <div style="display:flex;align-items:baseline;justify-content:space-between;gap:12px;margin-bottom:18px;flex-wrap:wrap;">
                <div>
                    <span class="section-tag" style="margin-bottom:4px;">CUSTOMERS_ALBUM</span>
                    <h2 style="font-family:var(--font-display);font-size:1.7rem;margin:0;">Our Happy Guests & Barkada Moments</h2>
                </div>
                <span id="customersCountTag" style="font-size:0.85rem;color:var(--text-muted);font-weight:600;"></span>
            </div>
            <div class="gallery-grid" id="customersGalleryGrid"></div>
        </section>

        <!-- Beachfront Scenery Section (SCENERY) -->
        <section id="sceneryGallerySection">
            <div style="display:flex;align-items:baseline;justify-content:space-between;gap:12px;margin-bottom:18px;flex-wrap:wrap;">
                <div>
                    <span class="section-tag" style="margin-bottom:4px;">SCENERY</span>
                    <h2 style="font-family:var(--font-display);font-size:1.7rem;margin:0;">Esprutingkle Beachfront & Sunset Views</h2>
                </div>
                <span id="sceneryCountTag" style="font-size:0.85rem;color:var(--text-muted);font-weight:600;"></span>
            </div>
            <div class="gallery-grid" id="sceneryGalleryGrid"></div>
        </section>
    </div>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
