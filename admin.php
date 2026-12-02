<?php
require_once __DIR__ . '/includes/auth.php';
$user = current_user();
if (!$user || $user['role'] !== 'admin') {
    header('Location: auth.php');
    exit;
}
$pageTitle = 'Admin Management Console';
require __DIR__ . '/includes/admin_header.php';
?>

<main class="container dash-layout">
    <div class="section-header" style="margin-bottom:22px;">
        <div>
            <span class="section-tag">Esprutingkle Beach Cafe — Staff & Owner Console • <?= htmlspecialchars($user['email']) ?></span>
            <h1 class="section-title" style="margin-bottom:4px;" id="adminSectionHeading">Reservations & Operations</h1>
            <p class="section-subtitle" id="adminSectionSub">Approve beachfront bookings, add new menus with dish photos, upload photos to the Customer & Scenery albums, and manage cafe zones.</p>
        </div>
        <div style="display:flex;gap:10px;flex-wrap:wrap;">
            <button type="button" class="btn btn-lagoon btn-sm" id="quickAddMenuBtn">+ Add Menu Item</button>
            <button type="button" class="btn btn-outline btn-sm" id="quickAddAlbumBtn">+ Upload Album Photo</button>
            <button type="button" class="btn btn-primary btn-sm" id="refreshAllBtn">↻ Refresh</button>
        </div>
    </div>

    <!-- Overview KPIs -->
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
            <div class="kpi-label">Menu & Photo Assets</div>
            <div class="kpi-value" id="kpiMenuTotal" style="color:var(--lagoon);">0</div>
            <div class="kpi-sub" id="kpiMenuCount">0 items • 0 album photos</div>
        </div>
        <div class="kpi-card">
            <div class="kpi-label">Confirmed Pre-Orders</div>
            <div class="kpi-value" id="kpiRevenue">₱0</div>
            <div class="kpi-sub" id="kpiCustomersSub">0 verified Gmail customers</div>
        </div>
    </div>

    <!-- Panel 1: Reservations -->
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
                        <th>Receipt</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="adminResBody"></tbody>
            </table>
        </div>
    </section>

    <!-- Panel 2: Menu Manager (Add New Menus + Dish Photos + New Categories) -->
    <section class="admin-tab-panel" id="panel-menu" style="display:none;">
        <div class="menu-toolbar">
            <div style="display:flex;gap:10px;flex-wrap:wrap;flex:1 1 auto;">
                <select id="menuFilterCategory" class="form-control" style="min-width:220px;">
                    <option value="all">All Menu Categories</option>
                </select>
                <input type="search" id="menuFilterSearch" class="search-input" placeholder="Search menu items...">
            </div>
            <div class="admin-menu-actions-row">
                <button type="button" class="btn btn-outline btn-sm" id="openAddCategoryModalBtn">+ New Category</button>
                <button type="button" class="btn btn-primary btn-sm" id="openAddMenuModalBtn">+ New Menu Item</button>
            </div>
        </div>

        <div class="admin-menu-grid" id="adminMenuBody"></div>
    </section>

    <!-- Panel 3: Photo Albums Manager (CUSTOMERS_ALBUM & SCENERY Uploader) -->
    <section class="admin-tab-panel" id="panel-albums" style="display:none;">
        <div class="card-panel" style="margin-bottom:26px;">
            <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:14px;">
                <div>
                    <h2 style="margin:0 0 4px;font-family:var(--font-display);font-size:1.45rem;">Upload New Photos to Cafe Albums</h2>
                    <p style="margin:0;color:var(--text-muted);font-size:0.86rem;">Uploaded photos appear immediately on the public Customer Gallery page.</p>
                </div>
                <a href="gallery.php" target="_blank" rel="noopener noreferrer" class="btn btn-outline btn-sm">Preview Public Gallery ↗</a>
            </div>

            <div id="albumUploadAlert"></div>

            <form id="albumUploadForm">
                <div class="form-grid" style="margin-bottom:12px;">
                    <div class="form-group">
                        <label for="uploadAlbumTarget">Select Target Album *</label>
                        <select id="uploadAlbumTarget" class="form-control" required>
                            <option value="customers">Customers Album (CUSTOMERS_ALBUM)</option>
                            <option value="scenery">Beachfront Scenery (SCENERY)</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="uploadAlbumFiles">Choose Photo(s) (JPG, PNG, WEBP, AVIF — up to 12 MB each) *</label>
                        <input type="file" id="uploadAlbumFiles" class="form-control" accept="image/jpeg,image/png,image/webp,image/avif" multiple required>
                    </div>
                </div>

                <div class="upload-dropzone" id="albumPreviewWrap" style="display:none;margin-bottom:14px;">
                    <div style="font-size:0.82rem;font-weight:700;color:var(--navy);">Selected Photos Ready to Upload:</div>
                    <div class="preview-strip" id="albumPreviewStrip"></div>
                </div>

                <button type="submit" class="btn btn-primary" id="albumUploadSubmitBtn">Upload Photo(s) to Album</button>
            </form>
        </div>

        <!-- Existing Customers Album Grid -->
        <div class="card-panel" style="margin-bottom:24px;">
            <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;">
                <h3 style="margin:0;font-family:var(--font-display);font-size:1.3rem;">Customers Album (<span id="adminCustAlbumCount">0</span> photos)</h3>
                <span class="chip">assets/images/CUSTOMERS_ALBUM</span>
            </div>
            <div class="album-admin-grid" id="adminCustAlbumGrid"></div>
        </div>

        <!-- Existing Scenery Album Grid -->
        <div class="card-panel">
            <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;">
                <h3 style="margin:0;font-family:var(--font-display);font-size:1.3rem;">Beachfront Scenery Album (<span id="adminScenAlbumCount">0</span> photos)</h3>
                <span class="chip">assets/images/SCENERY</span>
            </div>
            <div class="album-admin-grid" id="adminScenAlbumGrid"></div>
        </div>
    </section>

    <!-- Panel 4: Beach Spaces & Zones -->
    <section class="admin-tab-panel" id="panel-zones" style="display:none;">
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Beachfront Zone</th>
                        <th>Units</th>
                        <th>Capacity</th>
                        <th>Consumable Fee (₱)</th>
                        <th>Active</th>
                        <th>Save</th>
                    </tr>
                </thead>
                <tbody id="adminZonesBody"></tbody>
            </table>
        </div>
    </section>

    <!-- Panel 5: Customers & Users -->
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

    <!-- Panel 6: Gmail Outbox -->
    <section class="admin-tab-panel" id="panel-emails" style="display:none;">
        <div class="alert alert-info">
            <strong>Gmail Verification & Notification Log:</strong> Shows every 6-digit OTP and reservation email sent by Esprutingkle Beach Cafe.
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

<!-- Official Reservation Receipt Modal -->
<div class="modal-backdrop" id="receiptModal">
    <div class="modal-box receipt-modal-box">
        <button type="button" class="modal-close" data-close-modal="receiptModal">✕</button>
        <div id="receiptModalBody"></div>
        <div class="receipt-modal-footer">
            <button type="button" class="btn btn-outline btn-sm" id="receiptPrintBtn">🖨 Print / PDF</button>
            <button type="button" class="btn btn-primary btn-sm" id="receiptDownloadBtn">⬇ Download Receipt</button>
        </div>
    </div>
</div>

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

<!-- Menu Add / Edit Modal (with Dish Photo Upload) -->
<div class="modal-backdrop" id="menuModal">
    <div class="modal-box">
        <button type="button" class="modal-close" data-close-modal="menuModal">✕</button>
        <h3 id="menuModalTitle" style="margin:0 0 14px;font-family:var(--font-display);">Add New Menu Item</h3>
        <form id="menuItemForm" enctype="multipart/form-data">
            <input type="hidden" id="editItemId">
            <div class="form-grid">
                <div class="form-group full">
                    <label for="editItemCategory">Menu Category *</label>
                    <select id="editItemCategory" class="form-control" required></select>
                </div>
                <div class="form-group full">
                    <label for="editItemName">Dish / Drink Name *</label>
                    <input type="text" id="editItemName" class="form-control" required placeholder="e.g., Grilled Tuna Belly">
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
                    <textarea id="editItemDesc" rows="2" class="form-control" placeholder="Short appetizing description..."></textarea>
                </div>
                <div class="form-group full">
                    <label for="editItemPhoto">Dish Photo (Optional — Upload JPG, PNG, WEBP, or AVIF)</label>
                    <input type="file" id="editItemPhoto" class="form-control" accept="image/jpeg,image/png,image/webp,image/avif">
                    <div id="editItemPhotoPreviewWrap" style="display:none;margin-top:8px;">
                        <img id="editItemPhotoPreview" src="" alt="Preview" style="width:120px;height:90px;object-fit:cover;border-radius:10px;border:2px solid var(--gold);">
                    </div>
                </div>
                <div class="form-group">
                    <label><input type="checkbox" id="editItemBestseller"> Mark as ★ Bestseller</label>
                </div>
                <div class="form-group">
                    <label><input type="checkbox" id="editItemAvailable" checked> Available on Menu</label>
                </div>
            </div>
            <button type="submit" class="btn btn-primary btn-block" id="saveMenuItemBtn" style="margin-top:8px;">Save Menu Item</button>
        </form>
    </div>
</div>

<!-- Add New Menu Category Modal -->
<div class="modal-backdrop" id="categoryModal">
    <div class="modal-box">
        <button type="button" class="modal-close" data-close-modal="categoryModal">✕</button>
        <h3 style="margin:0 0 14px;font-family:var(--font-display);">Add New Menu Category</h3>
        <form id="categoryCreateForm" enctype="multipart/form-data">
            <div class="form-group">
                <label for="newCatName">Category Name *</label>
                <input type="text" id="newCatName" class="form-control" required placeholder="e.g., Seafood Platters, Cocktails">
            </div>
            <div class="form-group">
                <label for="newCatGroup">Menu Group *</label>
                <select id="newCatGroup" class="form-control" required>
                    <option value="food">Food & Grill</option>
                    <option value="drinks">Coffee, Shakes & Bar</option>
                    <option value="desserts">Desserts</option>
                </select>
            </div>
            <div class="form-group">
                <label for="newCatDesc">Short Description</label>
                <input type="text" id="newCatDesc" class="form-control" placeholder="Freshly prepared beachfront specials...">
            </div>
            <div class="form-group">
                <label for="newCatPhoto">Category Cover Photo (Optional)</label>
                <input type="file" id="newCatPhoto" class="form-control" accept="image/jpeg,image/png,image/webp,image/avif">
            </div>
            <button type="submit" class="btn btn-primary btn-block">Create Category</button>
        </form>
    </div>
</div>

<footer class="footer">
    <div class="container">
        <strong style="color:#FFFDF5;font-family:var(--font-display);font-size:1.1rem;"><?= htmlspecialchars(APP_NAME) ?> — Admin Console</strong>
        <div style="margin:6px 0;"><?= htmlspecialchars(APP_LOCATION) ?> • <?= htmlspecialchars(APP_PHONE) ?> • <?= htmlspecialchars(APP_EMAIL) ?></div>
    </div>
</footer>

<div class="toast" id="toast"></div>
<script src="assets/js/admin.js?v=<?= @filemtime(__DIR__ . '/assets/js/admin.js') ?: time() ?>"></script>
</body>
</html>
