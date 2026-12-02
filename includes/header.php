<?php
/**
 * Unified Navigation Header — Mobile-First Responsive across ALL Customer & Public pages
 */
require_once __DIR__ . '/auth.php';
$user = $user ?? current_user();
$pageTitle = $pageTitle ?? APP_NAME;
$activeNav = $activeNav ?? 'home';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?> — <?= htmlspecialchars(APP_NAME) ?></title>
    <link rel="stylesheet" href="assets/css/style.css?v=<?= @filemtime(__DIR__ . '/../assets/css/style.css') ?: time() ?>">
</head>
<body>
    <header class="navbar">
        <div class="container nav-inner">
            <a href="index.php" class="nav-brand">
                <div class="brand-mark">E</div>
                <div>
                    <div class="brand-title">Esprutingkle</div>
                    <div class="brand-sub">Beach Cafe • Hamtic, Antique</div>
                </div>
            </a>

            <nav class="nav-links" id="navLinks">
                <a href="index.php" class="<?= $activeNav === 'home' ? 'active' : '' ?>">Home</a>
                <a href="walkthrough.php" class="<?= $activeNav === 'walkthrough' ? 'active' : '' ?>">Walkthrough</a>
                <a href="spaces.php" class="<?= $activeNav === 'spaces' ? 'active' : '' ?>">Beach Spaces</a>
                <a href="menu.php" class="<?= $activeNav === 'menu' ? 'active' : '' ?>">Full Menu</a>
                <a href="gallery.php" class="<?= $activeNav === 'gallery' ? 'active' : '' ?>">Gallery</a>
                <a href="reserve.php" class="<?= $activeNav === 'reserve' ? 'active' : '' ?>">Reserve Now</a>
                <a href="contact.php" class="<?= $activeNav === 'contact' ? 'active' : '' ?>">Contact</a>

                <!-- Mobile-only account actions inside drawer so top bar never overflows -->
                <div class="mobile-drawer-auth">
                    <?php if ($user): ?>
                        <?php if ($user['role'] === 'admin'): ?>
                            <a href="admin.php" class="btn btn-primary btn-sm btn-block">Admin Console</a>
                        <?php else: ?>
                            <a href="customer.php" class="btn btn-primary btn-sm btn-block">My Bookings</a>
                        <?php endif; ?>
                        <button type="button" class="btn btn-outline btn-sm btn-block js-logout-trigger">Logout</button>
                    <?php else: ?>
                        <a href="auth.php" class="btn btn-primary btn-sm btn-block">Gmail Login / Sign Up</a>
                    <?php endif; ?>
                </div>
            </nav>

            <div class="nav-actions">
                <a href="reserve.php" class="bag-pill" title="View Pre-Order Bag & Reserve">
                    <span class="bag-label-full">Pre-order</span>
                    <span class="bag-label-short">Bag</span>
                    <span class="bag-count" id="navBagCount">0</span>
                </a>
                <div class="desktop-auth-actions">
                    <?php if ($user): ?>
                        <?php if ($user['role'] === 'admin'): ?>
                            <a href="admin.php" class="btn <?= $activeNav === 'admin' ? 'btn-lagoon' : 'btn-primary' ?> btn-sm">
                                Admin Console
                            </a>
                        <?php else: ?>
                            <a href="customer.php" class="btn <?= $activeNav === 'customer' ? 'btn-lagoon' : 'btn-primary' ?> btn-sm">
                                My Bookings
                            </a>
                        <?php endif; ?>
                        <button type="button" class="btn btn-outline btn-sm js-logout-trigger" id="navLogoutBtn">Logout</button>
                    <?php else: ?>
                        <a href="auth.php" class="btn btn-primary btn-sm">Gmail Login / Sign Up</a>
                    <?php endif; ?>
                </div>
                <button type="button" class="mobile-menu-btn" id="mobileMenuBtn" aria-label="Toggle Navigation">☰</button>
            </div>
        </div>
    </header>
    <script>
        (function () {
            document.addEventListener('DOMContentLoaded', function () {
                try {
                    const cart = JSON.parse(localStorage.getItem('esp_preorder_cart') || '[]');
                    const qty = cart.reduce((a, c) => a + Number(c.quantity || 0), 0);
                    const badge = document.getElementById('navBagCount');
                    if (badge) badge.textContent = qty;
                } catch (e) {}

                const mobileBtn = document.getElementById('mobileMenuBtn');
                if (mobileBtn && !mobileBtn.dataset.bound) {
                    mobileBtn.dataset.bound = '1';
                    mobileBtn.addEventListener('click', () => {
                        document.getElementById('navLinks')?.classList.toggle('open');
                    });
                }

                document.querySelectorAll('.js-logout-trigger').forEach((btn) => {
                    if (btn.dataset.bound) return;
                    btn.dataset.bound = '1';
                    btn.addEventListener('click', async () => {
                        await fetch('api/auth.php?action=logout', { method: 'POST' });
                        window.location.href = 'index.php';
                    });
                });
            });
        })();
    </script>
