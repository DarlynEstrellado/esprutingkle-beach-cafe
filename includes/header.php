<?php
/**
 * Unified Navigation Header — Mobile-First Responsive across ALL Customer & Public pages
 * Desktop: Single-line brand + nav links + Pre-order + Auth buttons
 * Mobile (<= 900px): Compact Brand + Bag + Menu Button; drawer holds all links + Sign In / Sign Up / Logout
 */
require_once __DIR__ . '/auth.php';
$user = $user ?? current_user();
$pageTitle = $pageTitle ?? APP_NAME;
$activeNav = $activeNav ?? 'home';
$cssVer = @filemtime(__DIR__ . '/../assets/css/style.css') ?: time();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0">
    <title><?= htmlspecialchars($pageTitle) ?> — <?= htmlspecialchars(APP_NAME) ?></title>
    <link rel="stylesheet" href="assets/css/style.css?v=<?= $cssVer ?>">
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

                <!-- Mobile Menu Bar Account Section (Sign In / Sign Up / My Bookings / Logout) -->
                <div class="mobile-drawer-auth">
                    <?php if ($user): ?>
                        <div class="mobile-drawer-user">Signed in as <?= htmlspecialchars($user['full_name']) ?></div>
                        <?php if ($user['role'] === 'admin'): ?>
                            <a href="admin.php" class="btn btn-primary btn-sm btn-block">Admin Console</a>
                        <?php else: ?>
                            <a href="customer.php" class="btn btn-primary btn-sm btn-block">My Bookings</a>
                        <?php endif; ?>
                        <button type="button" class="btn btn-outline btn-sm btn-block js-logout-trigger">Logout</button>
                    <?php else: ?>
                        <a href="auth.php?tab=login" class="btn btn-primary btn-sm btn-block">Sign In</a>
                        <a href="auth.php?tab=register" class="btn btn-lagoon btn-sm btn-block">Sign Up (Verified Gmail)</a>
                    <?php endif; ?>
                </div>
            </nav>

            <div class="nav-actions">
                <a href="reserve.php" class="bag-pill" title="View Pre-Order Bag & Reserve">
                    <span class="bag-label-full">Pre-order</span>
                    <span class="bag-label-short">Bag</span>
                    <span class="bag-count" id="navBagCount">0</span>
                </a>
                <?php if ($user): ?>
                    <div class="notif-wrap">
                        <button type="button" class="notif-bell-btn" id="notifBellBtn" aria-label="Notifications" aria-expanded="false" title="Notifications">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/>
                                <path d="M13.73 21a2 2 0 0 1-3.46 0"/>
                            </svg>
                            <span class="notif-badge" id="notifBadge" style="display:none;">0</span>
                        </button>
                        <div class="notif-dropdown" id="notifDropdown" role="region" aria-label="Notifications">
                            <div class="notif-dropdown-head">
                                <div>
                                    <strong>Notifications</strong>
                                    <span class="notif-head-sub" id="notifHeaderCount">All caught up</span>
                                </div>
                                <button type="button" class="notif-mark-all" id="notifMarkAllBtn" style="display:none;">Mark all read</button>
                            </div>
                            <div class="notif-list" id="notifList">
                                <div class="notif-empty">Loading notifications...</div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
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
                        <a href="auth.php?tab=login" class="btn btn-outline btn-sm">Sign In</a>
                        <a href="auth.php?tab=register" class="btn btn-primary btn-sm">Sign Up</a>
                    <?php endif; ?>
                </div>
                <button type="button" class="mobile-menu-btn" id="mobileMenuBtn" aria-label="Open Menu" aria-expanded="false">
                    <span class="menu-btn-icon">☰</span>
                    <span class="menu-btn-text">Menu</span>
                </button>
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
                const navLinks = document.getElementById('navLinks');
                if (mobileBtn && navLinks && !mobileBtn.dataset.bound) {
                    mobileBtn.dataset.bound = '1';
                    mobileBtn.addEventListener('click', () => {
                        const isOpen = navLinks.classList.toggle('open');
                        mobileBtn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
                        const icon = mobileBtn.querySelector('.menu-btn-icon');
                        if (icon) icon.textContent = isOpen ? '✕' : '☰';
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
    <?php if ($user): ?>
        <script src="assets/js/notifications.js?v=<?= @filemtime(__DIR__ . '/../assets/js/notifications.js') ?: time() ?>"></script>
    <?php endif; ?>
