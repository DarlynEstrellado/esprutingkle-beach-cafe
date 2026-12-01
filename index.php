<?php
$pageTitle = 'Beachfront Reservation & Virtual Walkthrough';
$activeNav = 'home';
require __DIR__ . '/includes/header.php';
?>

<!-- Hero Landing Section -->
<section class="hero">
    <div class="container hero-grid">
        <div>
            <div class="hero-eyebrow">📍 <?= htmlspecialchars(APP_LOCATION) ?> • <?= htmlspecialchars(APP_HOURS) ?></div>
            <h1>Sunset Coffee, Grilled Feasts & <span>Beachfront Calm</span></h1>
            <p class="hero-desc">
                Welcome to Esprutingkle Beach Cafe. Take a guided virtual walkthrough of our elevated bamboo nipa lofts,
                browse all 22 authentic menu categories, and reserve your favorite sunset spot in Hamtic, Antique.
            </p>
            <div class="hero-ctas">
                <a href="reserve.php" class="btn btn-primary">Reserve a Table / Loft</a>
                <a href="walkthrough.php" class="btn btn-outline">Start Virtual Walkthrough</a>
                <a href="menu.php" class="btn btn-outline">Explore Full Menu</a>
            </div>
            <div class="hero-stats">
                <div class="hero-stat">
                    <strong>7 Stops</strong>
                    <span>Virtual Cafe Tour</span>
                </div>
                <div class="hero-stat">
                    <strong>22 Boards</strong>
                    <span>Food, Coffee & Drinks</span>
                </div>
                <div class="hero-stat">
                    <strong>6 Zones</strong>
                    <span>Lofts, Shore & Bar</span>
                </div>
            </div>
        </div>

        <div class="hero-preview-card">
            <img src="assets/images/SCENERY/PIC5.jpg" alt="Hamtic Antique Sunset at Esprutingkle Beach Cafe">
            <div class="hero-preview-body">
                <span class="section-tag" style="margin-bottom:4px;">Golden Hour Favorite</span>
                <h3>Front-Row Antique Sunset</h3>
                <p style="margin:0;color:var(--text-muted);font-size:0.9rem;">
                    Book the 5:00 PM – 7:00 PM sunset slot at our 2nd-Floor Bamboo Nipa Loft or Beachfront Tables.
                </p>
                <div class="hero-preview-meta">
                    <span>📞 <?= htmlspecialchars(APP_PHONE) ?></span>
                    <span>✉️ <?= htmlspecialchars(APP_EMAIL) ?></span>
                    <span>✅ Verified Gmail Reservation System</span>
                </div>
                <a href="walkthrough.php" class="btn btn-lagoon btn-block">Start Guided Walkthrough →</a>
            </div>
        </div>
    </div>
</section>

<!-- Clean Navigation Hub Cards (Each opens its own dedicated page) -->
<section class="section section-alt">
    <div class="container">
        <div class="section-header">
            <div>
                <span class="section-tag">Explore Esprutingkle Beach Cafe</span>
                <h2 class="section-title">Where Would You Like to Go?</h2>
                <p class="section-subtitle">
                    Every experience has its own dedicated page — tour the venue, compare beachfront cottages, browse all 22 menu boards, or book your visit.
                </p>
            </div>
        </div>

        <div class="zones-grid">
            <a href="walkthrough.php" class="zone-card">
                <div class="zone-card-img">
                    <img src="assets/images/SCENERY/PIC25.jpg" alt="Virtual Walkthrough">
                    <span class="zone-fee-badge">7 Interactive Stops</span>
                </div>
                <div class="zone-card-body">
                    <h3>Virtual Walkthrough</h3>
                    <p>Step through our bougainvillea entrance, nipa espresso bar, bamboo lofts, and sunset shore with interactive hotspot pins.</p>
                    <span class="btn btn-outline btn-sm" style="align-self:flex-start;">Open Walkthrough →</span>
                </div>
            </a>

            <a href="spaces.php" class="zone-card">
                <div class="zone-card-img">
                    <img src="assets/images/SCENERY/PIC14.jpg" alt="Beach Spaces">
                    <span class="zone-fee-badge">6 Bookable Zones</span>
                </div>
                <div class="zone-card-body">
                    <h3>Beach Spaces & Cottages</h3>
                    <p>Compare seating capacities, amenities, and consumable fees for our Bamboo Lofts, Umbrella Lounge, and Event Areas.</p>
                    <span class="btn btn-outline btn-sm" style="align-self:flex-start;">View Beach Spaces →</span>
                </div>
            </a>

            <a href="menu.php" class="zone-card">
                <div class="zone-card-img">
                    <img src="assets/images/ESPRUTINGKLE_MENU/SHORT_ORDERS.webp" alt="Full Cafe Menu">
                    <span class="zone-fee-badge">22 Categories • 121 Items</span>
                </div>
                <div class="zone-card-body">
                    <h3>Full Cafe Menu</h3>
                    <p>Explore silogs, sizzling platters, grilled BBQ, seafood, lutong bahay, coffee, frappes, fruit shakes, and cold beers.</p>
                    <span class="btn btn-outline btn-sm" style="align-self:flex-start;">Browse Full Menu →</span>
                </div>
            </a>

            <a href="gallery.php" class="zone-card">
                <div class="zone-card-img">
                    <img src="assets/images/CUSTOMERS_ALBUM/PIC16.jpg" alt="Gallery">
                    <span class="zone-fee-badge">30 Real Photos</span>
                </div>
                <div class="zone-card-body">
                    <h3>Scenery & Customer Album</h3>
                    <p>Browse real beachfront scenery from Hamtic, Antique alongside happy moments shared by our guests and barkadas.</p>
                    <span class="btn btn-outline btn-sm" style="align-self:flex-start;">Open Gallery →</span>
                </div>
            </a>

            <a href="reserve.php" class="zone-card">
                <div class="zone-card-img">
                    <img src="assets/images/SCENERY/PIC1.jpg" alt="Reserve Now">
                    <span class="zone-fee-badge">Live Availability</span>
                </div>
                <div class="zone-card-body">
                    <h3>Reserve Now</h3>
                    <p>Check open slots in real time, attach optional food pre-orders, and get instant confirmation to your verified Gmail.</p>
                    <span class="btn btn-primary btn-sm" style="align-self:flex-start;">Book Your Spot →</span>
                </div>
            </a>

            <a href="contact.php" class="zone-card">
                <div class="zone-card-img">
                    <img src="assets/images/SCENERY/PIC30.jpg" alt="Contact & Location">
                    <span class="zone-fee-badge">Hamtic, Antique</span>
                </div>
                <div class="zone-card-body">
                    <h3>Contact & Directions</h3>
                    <p>Find us at Villavert - Jimenez, Hamtic, Antique. Call 09209384106, email us, or visit our official Facebook page.</p>
                    <span class="btn btn-outline btn-sm" style="align-self:flex-start;">Get Directions →</span>
                </div>
            </a>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
