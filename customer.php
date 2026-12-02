<?php
require_once __DIR__ . '/includes/auth.php';
$user = current_user();
if (!$user || (int)$user['is_verified'] !== 1) {
    header('Location: auth.php');
    exit;
}
$pageTitle = 'My Bookings';
$activeNav = 'customer';
require __DIR__ . '/includes/header.php';
?>

<main class="container dash-layout">
    <div class="section-header" style="margin-bottom:24px;">
        <div>
            <span class="section-tag">Verified Customer Account • <?= htmlspecialchars($user['email']) ?> ✓</span>
            <h1 class="section-title" style="margin-bottom:4px;">Maayong Adlaw, <?= htmlspecialchars($user['full_name']) ?>!</h1>
            <p class="section-subtitle">Track your beach cafe bookings, view pre-ordered dishes & total to pay, or plan your next sunset visit in Hamtic, Antique.</p>
        </div>
        <div style="display:flex;gap:10px;flex-wrap:wrap;">
            <?php if ($user['role'] === 'admin'): ?>
                <a href="admin.php" class="btn btn-lagoon">Admin Panel</a>
            <?php endif; ?>
            <a href="walkthrough.php" class="btn btn-outline">Virtual Walkthrough</a>
            <a href="reserve.php" class="btn btn-primary">+ New Reservation</a>
        </div>
    </div>

    <div class="kpi-grid">
        <div class="kpi-card">
            <div class="kpi-label">Total Bookings</div>
            <div class="kpi-value" id="kpiTotal">0</div>
            <div class="kpi-sub">All time visits</div>
        </div>
        <div class="kpi-card">
            <div class="kpi-label">Confirmed Upcoming</div>
            <div class="kpi-value" id="kpiConfirmed" style="color:var(--success);">0</div>
            <div class="kpi-sub">Ready for arrival</div>
        </div>
        <div class="kpi-card">
            <div class="kpi-label">Pending Approval</div>
            <div class="kpi-value" id="kpiPending" style="color:var(--sand);">0</div>
            <div class="kpi-sub">Awaiting cafe review</div>
        </div>
        <div class="kpi-card">
            <div class="kpi-label">Total Pre-Orders</div>
            <div class="kpi-value" id="kpiPreorder">₱0</div>
            <div class="kpi-sub">Active bookings</div>
        </div>
    </div>

    <div class="dash-tabs">
        <button type="button" class="pill-btn active" data-tab="bookings">My Reservations</button>
        <button type="button" class="pill-btn" data-tab="profile">Profile Settings</button>
    </div>

    <section id="tabBookings">
        <div id="bookingsContainer" style="display:flex;flex-direction:column;gap:16px;"></div>
    </section>

    <section id="tabProfile" style="display:none;">
        <div class="card-panel" style="max-width:560px;">
            <h3 style="margin:0 0 14px;font-family:var(--font-display);">My Profile</h3>
            <div id="profileAlert"></div>
            <form id="profileForm">
                <div class="form-group">
                    <label>Verified Gmail Address</label>
                    <input type="text" class="form-control" value="<?= htmlspecialchars($user['email']) ?> (Verified ✓)" disabled>
                </div>
                <div class="form-group">
                    <label for="profName">Full Name</label>
                    <input type="text" id="profName" class="form-control" value="<?= htmlspecialchars($user['full_name']) ?>" required>
                </div>
                <div class="form-group">
                    <label for="profPhone">Mobile Number</label>
                    <input type="tel" id="profPhone" class="form-control" value="<?= htmlspecialchars($user['phone'] ?? '') ?>" placeholder="09XX XXX XXXX">
                </div>
                <button type="submit" class="btn btn-primary">Save Changes</button>
            </form>
        </div>
    </section>
</main>

<footer class="footer site-footer">
    <div class="container">
        <div class="footer-bottom" style="border-top:none;padding-top:0;margin-top:0;">
            <div>
                <strong style="color:#FFFDF5;font-family:var(--font-display);font-size:1.05rem;"><?= htmlspecialchars(APP_NAME) ?></strong>
                <span style="margin-left:10px;opacity:0.85;"><?= htmlspecialchars(APP_LOCATION) ?> • <?= htmlspecialchars(APP_PHONE) ?></span>
            </div>
            <div style="display:flex;gap:14px;flex-wrap:wrap;">
                <a href="index.php">Home</a>
                <a href="menu.php">Menu</a>
                <a href="reserve.php">Reserve</a>
                <a href="contact.php">Contact</a>
            </div>
        </div>
    </div>
</footer>

<div class="toast" id="toast"></div>
<script src="assets/js/customer.js"></script>
</body>
</html>
