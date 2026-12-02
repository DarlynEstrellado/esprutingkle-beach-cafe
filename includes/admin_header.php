<?php
/**
 * Dedicated Admin Console Header — Completely distinct from the Customer navbar.
 * Stays fixed and consistent across every Admin section (Bookings, Menu, Photo Albums, Spaces, Customers, Outbox).
 */
require_once __DIR__ . '/auth.php';
$user = $user ?? current_user();
$pageTitle = $pageTitle ?? 'Admin Console';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?> — <?= htmlspecialchars(APP_NAME) ?></title>
    <link rel="stylesheet" href="assets/css/style.css?v=<?= @filemtime(__DIR__ . '/../assets/css/style.css') ?: time() ?>">
    <style>
        .admin-navbar {
            background: #162630;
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
        @media (max-width: 760px) {
            .admin-role-pill { display: none !important; }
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
            </nav>

            <div class="nav-actions">
                <span class="admin-role-pill">Admin</span>
                <button type="button" class="btn btn-primary btn-sm" id="adminLogoutBtn">Logout</button>
                <button type="button" class="mobile-menu-btn" id="adminMobileMenuBtn" aria-label="Admin Menu">☰</button>
            </div>
        </div>
    </header>
