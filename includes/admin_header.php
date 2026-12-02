<?php
/**
 * Dedicated Admin Console Header — Completely distinct from Customer navbar & Mobile Responsive
 */
require_once __DIR__ . '/auth.php';
$user = $user ?? current_user();
$pageTitle = $pageTitle ?? 'Admin Console';
$cssVer = @filemtime(__DIR__ . '/../assets/css/style.css') ?: time();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0">
    <title><?= htmlspecialchars($pageTitle) ?> — <?= htmlspecialchars(APP_NAME) ?></title>
    <link rel="stylesheet" href="assets/css/style.css?v=<?= $cssVer ?>">
    <style>
        .admin-navbar {
            background: linear-gradient(90deg, #0B1E28 0%, #122B38 55%, #0E232E 100%);
            border-bottom: 3px solid var(--aqua);
        }
        .admin-brand-mark {
            background: linear-gradient(135deg, var(--aqua), var(--gold));
            color: var(--navy);
        }
        .admin-nav-btn {
            background: transparent;
            border: none;
            color: var(--beige);
            font-size: 0.8rem;
            font-weight: 500;
            padding: 6px 11px;
            border-radius: 999px;
            cursor: pointer;
            transition: all 0.2s ease;
            white-space: nowrap;
            flex-shrink: 0;
        }
        .admin-nav-btn:hover {
            background: rgba(168, 218, 220, 0.14);
            color: var(--aqua);
        }
        .admin-nav-btn.active {
            background: var(--aqua);
            color: var(--navy);
            font-weight: 600;
        }
        .admin-role-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 11px;
            border-radius: 999px;
            background: rgba(216, 193, 138, 0.18);
            border: 1px solid var(--gold);
            color: var(--gold);
            font-size: 0.71rem;
            font-weight: 700;
            letter-spacing: 0.05em;
            text-transform: uppercase;
            white-space: nowrap;
            flex-shrink: 0;
        }
        .album-admin-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(175px, 1fr));
            gap: 14px;
            margin-top: 14px;
        }
        .album-admin-card {
            background: var(--ivory);
            border: 1.5px solid rgba(216, 193, 138, 0.75);
            border-radius: 14px;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            box-shadow: var(--shadow-sm);
        }
        .album-admin-card img {
            width: 100%;
            height: 135px;
            object-fit: cover;
        }
        .album-admin-meta {
            padding: 9px 10px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 6px;
            font-size: 0.74rem;
        }
        .upload-dropzone {
            border: 2px dashed var(--gold);
            background: var(--ivory);
            border-radius: 16px;
            padding: 20px;
            text-align: center;
        }
        .preview-strip {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 12px;
            justify-content: center;
        }
        .preview-strip img {
            width: 72px;
            height: 72px;
            object-fit: cover;
            border-radius: 10px;
            border: 2px solid var(--gold);
        }
        @media (max-width: 900px) {
            .admin-role-pill,
            .admin-desktop-logout { display: none !important; }
            .album-admin-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
    </style>
</head>
<body>
    <header class="navbar admin-navbar">
        <div class="container nav-inner">
            <a href="admin.php" class="nav-brand">
                <div class="brand-mark admin-brand-mark">A</div>
                <div>
                    <div class="brand-title">Esprutingkle Admin</div>
                    <div class="brand-sub" style="color:var(--aqua);">Cafe Management Console</div>
                </div>
            </a>

            <nav class="nav-links" id="adminNavLinks" style="gap:6px;">
                <button type="button" class="admin-nav-btn active" data-admin-tab="reservations">Bookings</button>
                <button type="button" class="admin-nav-btn" data-admin-tab="menu">Menu Manager</button>
                <button type="button" class="admin-nav-btn" data-admin-tab="albums">Photo Albums</button>
                <button type="button" class="admin-nav-btn" data-admin-tab="zones">Beach Spaces</button>
                <button type="button" class="admin-nav-btn" data-admin-tab="users">Customers</button>
                <button type="button" class="admin-nav-btn" data-admin-tab="emails">Gmail Outbox</button>

                <!-- Mobile Menu Drawer Logout -->
                <div class="mobile-drawer-auth">
                    <div class="mobile-drawer-user">Admin: <?= htmlspecialchars($user['email'] ?? '') ?></div>
                    <button type="button" class="btn btn-primary btn-sm btn-block js-admin-logout">Logout</button>
                </div>
            </nav>

            <div class="nav-actions">
                <div class="notif-wrap">
                    <button type="button" class="notif-bell-btn" id="notifBellBtn" aria-label="Admin Notifications" aria-expanded="false" title="Admin Notifications">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/>
                            <path d="M13.73 21a2 2 0 0 1-3.46 0"/>
                        </svg>
                        <span class="notif-badge" id="notifBadge" style="display:none;">0</span>
                    </button>
                    <div class="notif-dropdown" id="notifDropdown" role="region" aria-label="Admin Notifications">
                        <div class="notif-dropdown-head">
                            <div>
                                <strong>Admin Alerts</strong>
                                <span class="notif-head-sub" id="notifHeaderCount">All caught up</span>
                            </div>
                            <button type="button" class="notif-mark-all" id="notifMarkAllBtn" style="display:none;">Mark all read</button>
                        </div>
                        <div class="notif-list" id="notifList">
                            <div class="notif-empty">Loading notifications...</div>
                        </div>
                    </div>
                </div>
                <span class="admin-role-pill">Admin</span>
                <button type="button" class="btn btn-primary btn-sm admin-desktop-logout js-admin-logout" id="adminLogoutBtn">Logout</button>
                <button type="button" class="mobile-menu-btn" id="adminMobileMenuBtn" aria-label="Open Admin Menu" aria-expanded="false">
                    <span class="menu-btn-icon">☰</span>
                    <span class="menu-btn-text">Menu</span>
                </button>
            </div>
        </div>
    </header>
    <script src="assets/js/notifications.js?v=<?= @filemtime(__DIR__ . '/../assets/js/notifications.js') ?: time() ?>"></script>
