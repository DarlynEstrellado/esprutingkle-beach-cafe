<?php
require_once __DIR__ . '/includes/auth.php';
$user = current_user();
if (!$user || $user['role'] !== 'admin') {
    header('Location: auth.php');
    exit;
}
$pageTitle = 'Admin Dashboard';
$activeNav = 'admin';
require __DIR__ . '/includes/header.php';
?>

<main class="container dash-layout">
    <div class="section-header" style="margin-bottom:22px;">
        <div>
            <span class="section-tag">Esprutingkle Cafe Admin • <?= htmlspecialchars($user['email']) ?></span>
            <h1 class="section-title" style="margin-bottom:4px;">Operations Dashboard</h1>
            <p class="section-subtitle">Manage reservations, approve sunset bookings, update all 22 menu boards, configure beachfront zones, and monitor Gmail verification logs.</p>
        </div>
        <div style="display:flex;gap:10px;flex-wrap:wrap;">
            <a href="customer.php" class="btn btn-outline">My Personal Bookings</a>
            <button type="button" class="btn btn-primary" id="refreshAllBtn">↻ Refresh Data</button>
        </div>
    </div>

    <!-- KPIs -->
    <div class="kpi-grid">
        <div class="kpi-card">
            <div class="kpi-label">Pending Approvals</div>
            <div class="kpi-value" id="kpiPending" style="color:var(--sand);">0</div>
            <div class="kpi-sub">Needs review</div>
        </div>
        <div class="kpi-card">
            <div class="kpi-label">Today's Bookings</div>
            <div class="kpi-value" id="kpiToday">0</div>
            <div class="kpi-sub" id="kpiTodayGuests">0 guests expected</div>
        </div>
        <div class="kpi-card">
            <div class="kpi-label">Verified Customers</div>
            <div class="kpi-value" id="kpiCustomers" style="color:var(--success);">0</div>
            <div class="kpi-sub">Verified @gmail.com users</div>
        </div>
        <div class="kpi-card">
            <div class="kpi-label">Pre-Order Value</div>
            <div class="kpi-value" id="kpiRevenue">₱0</div>
            <div class="kpi-sub" id="kpiMenuCount">0 menu items active</div>
        </div>
    </div>

    <!-- Tabs -->
    <div class="dash-tabs" id="adminTabs">
        <button type="button" class="pill-btn active" data-tab="reservations">📅 Reservations</button>
        <button type="button" class="pill-btn" data-tab="menu">🍽️ Menu Manager (22 Categories)</button>
        <button type="button" class="pill-btn" data-tab="zones">🏖️ Beach Spaces & Zones</button>
        <button type="button" class="pill-btn" data-tab="users">👥 Customers & Users</button>
        <button type="button" class="pill-btn" data-tab="emails">✉️ Gmail OTP & Mail Outbox</button>
    </div>

    <!-- Tab 1: Reservations -->
    <section class="admin-tab-panel" id="panel-reservations">
        <div class="menu-toolbar">
            <div style="display:flex;gap:10px;flex-wrap:wrap;">
                <select id="resFilterStatus" class="form-control" style="min-width:160px;">
                    <option value="">All Statuses</option>
                    <option value="pending">Pending</option>
                    <option value="confirmed">Confirmed</option>
                    <option value="checked_in">Checked-In</option>
                    <option value="completed">Completed</option>
                    <option value="cancelled">Cancelled</option>
                </select>
                <input type="date" id="resFilterDate" class="form-control">
                <input type="search" id="resFilterSearch" class="search-input" placeholder="Search ref, name, Gmail, phone...">
            </div>
            <button type="button" class="btn btn-outline btn-sm" id="resFilterReset">Reset Filters</button>
        </div>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Reference & Status</th>
                        <th>Customer (Verified Gmail)</th>
                        <th>Date, Slot & Zone</th>
                        <th>Pre-Orders & Total</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="adminResBody"></tbody>
            </table>
        </div>
    </section>

    <!-- Tab 2: Menu Manager -->
    <section class="admin-tab-panel" id="panel-menu" style="display:none;">
        <div class="menu-toolbar">
            <div style="display:flex;gap:10px;flex-wrap:wrap;">
                <select id="menuFilterCategory" class="form-control" style="min-width:220px;">
                    <option value="all">All 22 Menu Categories</option>
                </select>
                <input type="search" id="menuFilterSearch" class="search-input" placeholder="Search menu items...">
            </div>
            <button type="button" class="btn btn-primary" id="openAddMenuModalBtn">+ Add New Menu Item</button>
        </div>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Item</th>
                        <th>Category</th>
                        <th>Serving</th>
                        <th>Price</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="adminMenuBody"></tbody>
            </table>
        </div>
    </section>

    <!-- Tab 3: Zones -->
    <section class="admin-tab-panel" id="panel-zones" style="display:none;">
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Beachfront Zone</th>
                        <th>Units</th>
                        <th>Capacity</th>
                        <th>Consumable Fee</th>
                        <th>Active</th>
                        <th>Save</th>
                    </tr>
                </thead>
                <tbody id="adminZonesBody"></tbody>
            </table>
        </div>
    </section>

    <!-- Tab 4: Users -->
    <section class="admin-tab-panel" id="panel-users" style="display:none;">
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Gmail Address</th>
                        <th>Phone</th>
                        <th>Role</th>
                        <th>Verified</th>
                        <th>Bookings</th>
                        <th>Joined</th>
                    </tr>
                </thead>
                <tbody id="adminUsersBody"></tbody>
            </table>
        </div>
    </section>

    <!-- Tab 5: Email & OTP Logs -->
    <section class="admin-tab-panel" id="panel-emails" style="display:none;">
        <div class="alert alert-info">
            <strong>Gmail Verification & Notification Log:</strong> Shows every 6-digit OTP and reservation email sent via SMTP or Local Preview Mode. Configure Gmail SMTP credentials in <code>config/config.php</code> to deliver live emails.
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Time</th>
                        <th>Recipient Gmail</th>
                        <th>Subject</th>
                        <th>OTP Code</th>
                        <th>Delivery</th>
                    </tr>
                </thead>
                <tbody id="adminEmailsBody"></tbody>
            </table>
        </div>
    </section>
</main>

<!-- Reservation Status Modal -->
<div class="modal-backdrop" id="statusModal">
    <div class="modal-box">
        <button type="button" class="modal-close" data-close-modal="statusModal">✕</button>
        <h3 style="margin:0 0 14px;font-family:var(--font-display);">Update Reservation Status</h3>
        <form id="statusUpdateForm">
            <input type="hidden" id="modalResId">
            <div class="form-group">
                <label>Reference Code</label>
                <input type="text" id="modalResRef" class="form-control" disabled>
            </div>
            <div class="form-group">
                <label for="modalResStatus">New Status</label>
                <select id="modalResStatus" class="form-control">
                    <option value="pending">Pending</option>
                    <option value="confirmed">Confirmed</option>
                    <option value="checked_in">Checked-In (Arrived)</option>
                    <option value="completed">Completed</option>
                    <option value="cancelled">Cancelled</option>
                </select>
            </div>
            <div class="form-group">
                <label for="modalResNotes">Message / Note to Customer (Emailed to their Gmail)</label>
                <textarea id="modalResNotes" rows="3" class="form-control" placeholder="e.g., Reserved Bamboo Loft #2 for sunset. See you!"></textarea>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Save & Notify Customer</button>
        </form>
    </div>
</div>

<!-- Menu Add / Edit Modal -->
<div class="modal-backdrop" id="menuModal">
    <div class="modal-box">
        <button type="button" class="modal-close" data-close-modal="menuModal">✕</button>
        <h3 id="menuModalTitle" style="margin:0 0 14px;font-family:var(--font-display);">Add Menu Item</h3>
        <form id="menuItemForm">
            <input type="hidden" id="editItemId">
            <div class="form-grid">
                <div class="form-group full">
                    <label for="editItemCategory">Menu Category *</label>
                    <select id="editItemCategory" class="form-control" required></select>
                </div>
                <div class="form-group full">
                    <label for="editItemName">Item Name *</label>
                    <input type="text" id="editItemName" class="form-control" required placeholder="e.g., Iced Spanish Latte">
                </div>
                <div class="form-group">
                    <label for="editItemPrice">Price (₱) *</label>
                    <input type="number" step="0.01" min="1" id="editItemPrice" class="form-control" required>
                </div>
                <div class="form-group">
                    <label for="editItemServing">Serving Size</label>
                    <input type="text" id="editItemServing" class="form-control" placeholder="Solo / 2-3 Pax / 16 oz">
                </div>
                <div class="form-group full">
                    <label for="editItemDesc">Description</label>
                    <textarea id="editItemDesc" rows="2" class="form-control"></textarea>
                </div>
                <div class="form-group">
                    <label><input type="checkbox" id="editItemBestseller"> Mark as ★ Bestseller</label>
                </div>
                <div class="form-group">
                    <label><input type="checkbox" id="editItemAvailable" checked> Available on Menu</label>
                </div>
            </div>
            <button type="submit" class="btn btn-primary btn-block" style="margin-top:8px;">Save Menu Item</button>
        </form>
    </div>
</div>

<footer class="footer">
    <div class="container">
        <strong style="color:#FFFDF5;font-family:var(--font-display);font-size:1.1rem;"><?= htmlspecialchars(APP_NAME) ?></strong>
        <div style="margin:6px 0;"><?= htmlspecialchars(APP_LOCATION) ?> • <?= htmlspecialchars(APP_PHONE) ?> • <?= htmlspecialchars(APP_EMAIL) ?></div>
        <div style="font-size:0.8rem;opacity:0.75;">© <?= date('Y') ?> <?= htmlspecialchars(APP_NAME) ?>. All rights reserved.</div>
    </div>
</footer>

<div class="toast" id="toast"></div>
<script src="assets/js/admin.js"></script>
</body>
</html>
