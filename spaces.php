<?php
$pageTitle = 'Beach Spaces & Cottages';
$activeNav = 'spaces';
require __DIR__ . '/includes/header.php';
?>

<main class="section" style="padding-top:112px;min-height:calc(100vh - 140px);">
    <div class="container">
        <div class="section-header">
            <div>
                <span class="section-tag">Seating & Cottages</span>
                <h1 class="section-title">Choose Your Beachfront Space</h1>
                <p class="section-subtitle">
                    From elevated 2nd-floor bamboo nipa lofts overlooking Hamtic's sunset coastline to palm-shaded beach umbrellas and our cozy nipa espresso bar.
                </p>
            </div>
            <div style="display:flex;gap:10px;flex-wrap:wrap;">
                <a href="walkthrough.php" class="btn btn-outline">Take Virtual Walkthrough</a>
                <a href="reserve.php" class="btn btn-primary">Go to Reservation Form →</a>
            </div>
        </div>

        <div class="zones-grid" id="zonesGrid"></div>
    </div>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
