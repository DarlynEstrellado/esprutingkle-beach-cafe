/**
 * Esprutingkle Beach Cafe — Dedicated Admin Operations Console JS
 * Manages Reservations, Menu Items & Categories (with Photo Upload),
 * Photo Albums (CUSTOMERS_ALBUM & SCENERY), Beach Spaces, Customers & Outbox.
 */

(() => {
    let allCategories = [];
    let allMenuItems = [];
    let allReservations = [];

    const tabMeta = {
        reservations: ['Reservations & Bookings', 'Review incoming requests, confirm sunset spots, and inspect customer pre-orders.'],
        menu: ['Menu & Dish Manager', 'Add new dishes with custom photos, create new categories, update prices, or mark items sold out.'],
        albums: ['Photo Albums Manager', 'Upload new guest photos to CUSTOMERS_ALBUM or beachfront photos to SCENERY — live on the public Gallery.'],
        zones: ['Beach Spaces & Cottages', 'Adjust unit counts, guest capacity, and consumable minimum fees for all 6 beachfront zones.'],
        users: ['Registered Customers & Staff', 'View verified Gmail accounts and customer reservation counts.'],
        emails: ['Gmail OTP & Notification Outbox', 'Inspect verification codes and reservation emails delivered by the system.'],
    };

    const peso = (v) => '₱' + Number(v || 0).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const escapeHtml = (s) => String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');

    function showToast(msg) {
        const t = document.getElementById('toast');
        if (!t) return;
        t.textContent = msg;
        t.classList.add('show');
        clearTimeout(t._t);
        t._t = setTimeout(() => t.classList.remove('show'), 3200);
    }

    function openModal(id) { document.getElementById(id)?.classList.add('open'); }
    function closeModal(id) { document.getElementById(id)?.classList.remove('open'); }

    function switchAdminTab(tab) {
        document.querySelectorAll('[data-admin-tab]').forEach(btn => {
            btn.classList.toggle('active', btn.dataset.adminTab === tab);
        });
        document.querySelectorAll('.admin-tab-panel').forEach(p => {
            p.style.display = p.id === 'panel-' + tab ? 'block' : 'none';
        });
        const meta = tabMeta[tab];
        if (meta) {
            document.getElementById('adminSectionHeading').textContent = meta[0];
            document.getElementById('adminSectionSub').textContent = meta[1];
        }
        document.getElementById('adminNavLinks')?.classList.remove('open');
        const mBtn = document.getElementById('adminMobileMenuBtn');
        if (mBtn) {
            mBtn.setAttribute('aria-expanded', 'false');
            const icon = mBtn.querySelector('.menu-btn-icon');
            if (icon) icon.textContent = '☰';
        }
    }

    // ---------- Dashboard KPIs ----------
    async function loadDashboard() {
        const res = await fetch('api/admin.php?action=dashboard');
        const data = await res.json();
        if (!data.success) return;
        const k = data.kpis;
        document.getElementById('kpiPending').textContent = k.pending_reservations;
        document.getElementById('kpiToday').textContent = k.today_reservations;
        document.getElementById('kpiTodayGuests').textContent = `${k.today_guests} guests expected today`;
        document.getElementById('kpiMenuTotal').textContent = k.total_menu_items;
        document.getElementById('kpiMenuCount').textContent = `${k.available_menu_items} active dishes • ${k.album_photos_count ?? 0} album photos`;
        document.getElementById('kpiRevenue').textContent = peso(k.preorder_revenue);
        document.getElementById('kpiCustomersSub').textContent = `${k.verified_customers} verified Gmail customers`;
    }

    // ---------- Reservations ----------
    async function loadReservations() {
        const status = document.getElementById('resFilterStatus').value;
        const date = document.getElementById('resFilterDate').value;
        const search = document.getElementById('resFilterSearch').value.trim();

        const qs = new URLSearchParams({ action: 'all', status, date, search });
        const res = await fetch(`api/reservations.php?${qs}`);
        const data = await res.json();
        if (!data.success) return;

        allReservations = data.reservations || [];
        const tbody = document.getElementById('adminResBody');
        if (allReservations.length === 0) {
            tbody.innerHTML = `<tr><td colspan="5" style="text-align:center;color:var(--text-muted);padding:26px;">No reservations match the current filter.</td></tr>`;
            return;
        }

        tbody.innerHTML = allReservations.map(r => {
            const totalDue = Number(r.total_amount_due ?? Math.max(Number(r.consumable_fee || 0), Number(r.preorder_total || 0)));
            const itemsSummary = r.items && r.items.length > 0
                ? `<div style="margin-bottom:4px;"><strong style="color:var(--navy);">Est. Total: ${peso(totalDue)}</strong> <span style="font-size:0.78rem;color:var(--text-muted);">(Food: ${peso(r.preorder_total)})</span></div>
                   <div style="font-size:0.78rem;color:var(--text-muted);">${r.items.map(i => `${i.quantity}× ${escapeHtml(i.item_name)}`).join(', ')}</div>`
                : `<div style="margin-bottom:4px;"><strong style="color:var(--navy);">Est. Total: ${peso(totalDue)}</strong></div>
                   <span style="color:var(--text-muted);font-size:0.8rem;">Order at cafe</span>`;

            return `
                <tr>
                    <td>
                        <strong style="color:var(--sunset);">${escapeHtml(r.reference_code)}</strong><br>
                        <span class="status-badge status-${escapeHtml(r.status)}" style="margin-top:4px;">${escapeHtml(r.status.replace('_', ' '))}</span>
                    </td>
                    <td>
                        <strong>${escapeHtml(r.customer_name)}</strong><br>
                        <span style="font-size:0.8rem;color:var(--text-muted);">${escapeHtml(r.customer_email)}</span><br>
                        <span style="font-size:0.8rem;">📞 ${escapeHtml(r.contact_phone)}</span>
                    </td>
                    <td>
                        <strong>${escapeHtml(r.zone_name)}</strong><br>
                        <span>📅 ${escapeHtml(r.reservation_date)}</span><br>
                        <span style="font-size:0.8rem;color:var(--text-muted);">${escapeHtml(r.time_slot)} • 👥 ${r.guests_count} pax</span>
                    </td>
                    <td>
                        ${itemsSummary}
                        ${r.special_requests ? `<div style="margin-top:6px;font-size:0.78rem;color:var(--sunset);font-weight:600;">Note: ${escapeHtml(r.special_requests)}</div>` : ''}
                    </td>
                    <td>
                        <div style="display:flex;flex-direction:column;gap:6px;">
                            ${r.status === 'pending' ? `<button type="button" class="btn btn-lagoon btn-sm" data-quick-confirm="${r.id}">✓ Quick Confirm</button>` : ''}
                            <button type="button" class="btn btn-outline btn-sm" data-manage-res="${r.id}">Manage Status</button>
                        </div>
                    </td>
                </tr>
            `;
        }).join('');

        tbody.querySelectorAll('[data-quick-confirm]').forEach(btn => {
            btn.addEventListener('click', async () => {
                const id = Number(btn.dataset.quickConfirm);
                const res = await fetch('api/reservations.php?action=update_status', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'update_status', id, status: 'confirmed', admin_notes: 'Confirmed by Esprutingkle Beach Cafe! See you soon.' }),
                });
                const out = await res.json();
                showToast(out.message || out.error);
                loadDashboard();
                loadReservations();
                loadEmails();
            });
        });

        tbody.querySelectorAll('[data-manage-res]').forEach(btn => {
            btn.addEventListener('click', () => {
                const r = allReservations.find(x => x.id === Number(btn.dataset.manageRes));
                if (!r) return;
                document.getElementById('modalResId').value = r.id;
                document.getElementById('modalResRef').value = `${r.reference_code} — ${r.customer_name}`;
                document.getElementById('modalResStatus').value = r.status;
                document.getElementById('modalResNotes').value = r.admin_notes || '';
                openModal('statusModal');
            });
        });
    }

    // ---------- Menu Manager ----------
    async function loadAdminMenu() {
        const res = await fetch('api/menu.php?action=list&include_unavailable=1');
        const data = await res.json();
        if (!data.success) return;

        allCategories = data.categories || [];
        allMenuItems = data.items || [];

        const filterSel = document.getElementById('menuFilterCategory');
        const currentFilter = filterSel.value || 'all';
        filterSel.innerHTML = `<option value="all">All ${allCategories.length} Categories (${allMenuItems.length} items)</option>` +
            allCategories.map(c => `<option value="${escapeHtml(c.slug)}">${escapeHtml(c.name)}</option>`).join('');
        filterSel.value = currentFilter;

        const editCatSel = document.getElementById('editItemCategory');
        editCatSel.innerHTML = allCategories.map(c => `<option value="${c.id}">${escapeHtml(c.name)}</option>`).join('');

        renderAdminMenuTable();
    }

    function renderAdminMenuTable() {
        const cat = document.getElementById('menuFilterCategory').value;
        const q = document.getElementById('menuFilterSearch').value.trim().toLowerCase();

        const rows = allMenuItems.filter(it => {
            if (cat !== 'all' && it.category_slug !== cat) return false;
            if (q && !(it.name.toLowerCase().includes(q) || (it.description || '').toLowerCase().includes(q) || it.category_name.toLowerCase().includes(q))) return false;
            return true;
        });

        const grid = document.getElementById('adminMenuBody');
        if (rows.length === 0) {
            grid.innerHTML = `<div class="card-panel" style="grid-column:1/-1;text-align:center;color:var(--text-muted);padding:28px;">No menu items match your filter.</div>`;
            return;
        }

        grid.innerHTML = rows.map(it => `
            <article class="admin-menu-card">
                <div class="admin-menu-card-top">
                    <img src="${escapeHtml(it.image_path)}" alt="${escapeHtml(it.name)}" class="admin-menu-thumb" loading="lazy">
                    <div class="admin-menu-info">
                        <div class="admin-menu-title-row">
                            <h4>${escapeHtml(it.name)} ${it.is_bestseller ? '<span style="color:var(--sunset);">★</span>' : ''}</h4>
                            <span class="price-tag">${peso(it.price)}</span>
                        </div>
                        <div class="admin-menu-meta">
                            <span class="chip">${escapeHtml(it.category_name)}</span>
                            <span class="chip">${escapeHtml(it.serving_size || 'Solo')}</span>
                            <span class="status-badge ${it.is_available ? 'status-confirmed' : 'status-cancelled'}">
                                ${it.is_available ? 'Available' : 'Sold Out'}
                            </span>
                        </div>
                    </div>
                </div>
                ${it.description ? `<p class="admin-menu-desc">${escapeHtml(it.description)}</p>` : ''}
                <div class="admin-menu-card-actions">
                    <button type="button" class="btn btn-outline btn-sm" data-edit-item="${it.id}">Edit</button>
                    <button type="button" class="btn btn-lagoon btn-sm" data-toggle-item="${it.id}">${it.is_available ? 'Mark Sold Out' : 'Restock'}</button>
                    <button type="button" class="btn btn-danger btn-sm" data-del-item="${it.id}">Delete</button>
                </div>
            </article>
        `).join('');

        grid.querySelectorAll('[data-edit-item]').forEach(btn => {
            btn.addEventListener('click', () => {
                const it = allMenuItems.find(x => x.id === Number(btn.dataset.editItem));
                if (!it) return;
                document.getElementById('menuModalTitle').textContent = 'Edit Menu Item';
                document.getElementById('editItemId').value = it.id;
                document.getElementById('editItemCategory').value = it.category_id;
                document.getElementById('editItemName').value = it.name;
                document.getElementById('editItemPrice').value = it.price;
                document.getElementById('editItemServing').value = it.serving_size || '';
                document.getElementById('editItemDesc').value = it.description || '';
                document.getElementById('editItemBestseller').checked = !!it.is_bestseller;
                document.getElementById('editItemAvailable').checked = !!it.is_available;
                document.getElementById('editItemPhoto').value = '';
                const prevWrap = document.getElementById('editItemPhotoPreviewWrap');
                const prevImg = document.getElementById('editItemPhotoPreview');
                if (it.image_path) {
                    prevImg.src = it.image_path;
                    prevWrap.style.display = 'block';
                } else {
                    prevWrap.style.display = 'none';
                }
                openModal('menuModal');
            });
        });

        grid.querySelectorAll('[data-toggle-item]').forEach(btn => {
            btn.addEventListener('click', async () => {
                const res = await fetch('api/menu.php?action=toggle_item', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'toggle_item', id: Number(btn.dataset.toggleItem) }),
                });
                const out = await res.json();
                showToast(out.message || out.error);
                loadAdminMenu();
                loadDashboard();
            });
        });

        grid.querySelectorAll('[data-del-item]').forEach(btn => {
            btn.addEventListener('click', async () => {
                if (!confirm('Permanently delete this menu item?')) return;
                const res = await fetch('api/menu.php?action=delete_item', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'delete_item', id: Number(btn.dataset.delItem) }),
                });
                const out = await res.json();
                showToast(out.message || out.error);
                loadAdminMenu();
                loadDashboard();
            });
        });
    }

    // ---------- Photo Albums Manager (CUSTOMERS_ALBUM & SCENERY) ----------
    async function loadAlbums() {
        const res = await fetch('api/admin.php?action=gallery_list');
        const data = await res.json();
        if (!data.success) return;

        const cust = data.customers_album || [];
        const scen = data.scenery_album || [];
        document.getElementById('adminCustAlbumCount').textContent = cust.length;
        document.getElementById('adminScenAlbumCount').textContent = scen.length;

        const renderGrid = (elId, photos, albumKey) => {
            const el = document.getElementById(elId);
            if (!photos.length) {
                el.innerHTML = `<div style="color:var(--text-muted);font-size:0.85rem;">No photos in this album yet.</div>`;
                return;
            }
            el.innerHTML = photos.map(p => `
                <div class="album-admin-card">
                    <img src="${escapeHtml(p.path)}" alt="${escapeHtml(p.filename)}" loading="lazy">
                    <div class="album-admin-meta">
                        <div style="min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="${escapeHtml(p.filename)}">
                            <strong>${escapeHtml(p.filename)}</strong><br>
                            <span style="color:var(--text-muted);">${p.size_kb} KB</span>
                        </div>
                        <button type="button" class="btn btn-danger btn-sm" style="padding:4px 8px;font-size:0.72rem;" data-del-photo="${escapeHtml(p.filename)}" data-del-album="${albumKey}">✕</button>
                    </div>
                </div>
            `).join('');

            el.querySelectorAll('[data-del-photo]').forEach(btn => {
                btn.addEventListener('click', async () => {
                    const fname = btn.dataset.delPhoto;
                    const alb = btn.dataset.delAlbum;
                    if (!confirm(`Delete "${fname}" from this album?`)) return;
                    const res = await fetch('api/admin.php?action=delete_album_photo', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ action: 'delete_album_photo', album: alb, filename: fname }),
                    });
                    const out = await res.json();
                    showToast(out.message || out.error);
                    if (out.success) {
                        loadAlbums();
                        loadDashboard();
                    }
                });
            });
        };

        renderGrid('adminCustAlbumGrid', cust, 'customers');
        renderGrid('adminScenAlbumGrid', scen, 'scenery');
    }

    // ---------- Zones ----------
    async function loadZones() {
        const res = await fetch('api/admin.php?action=zones');
        const data = await res.json();
        if (!data.success) return;

        const tbody = document.getElementById('adminZonesBody');
        tbody.innerHTML = (data.zones || []).map(z => `
            <tr data-zone-row="${z.id}">
                <td>
                    <div style="display:flex;align-items:center;gap:10px;">
                        <img src="${escapeHtml(z.image_path)}" alt="" style="width:54px;height:42px;object-fit:cover;border-radius:8px;">
                        <input type="text" class="form-control z-name" value="${escapeHtml(z.name)}" style="min-width:200px;">
                    </div>
                </td>
                <td><input type="number" class="form-control z-units" value="${z.total_units}" min="1" style="width:76px;"></td>
                <td>
                    <div style="display:flex;align-items:center;gap:6px;">
                        <input type="number" class="form-control z-min" value="${z.capacity_min}" min="1" style="width:66px;">–
                        <input type="number" class="form-control z-max" value="${z.capacity_max}" min="1" style="width:66px;">
                    </div>
                </td>
                <td><input type="number" class="form-control z-fee" value="${z.consumable_fee}" min="0" step="50" style="width:105px;"></td>
                <td><input type="checkbox" class="z-active" ${Number(z.is_active) ? 'checked' : ''}></td>
                <td><button type="button" class="btn btn-primary btn-sm z-save">Save</button></td>
            </tr>
        `).join('');

        tbody.querySelectorAll('.z-save').forEach(btn => {
            btn.addEventListener('click', async () => {
                const tr = btn.closest('tr');
                const payload = {
                    action: 'update_zone',
                    id: Number(tr.dataset.zoneRow),
                    name: tr.querySelector('.z-name').value.trim(),
                    total_units: Number(tr.querySelector('.z-units').value),
                    capacity_min: Number(tr.querySelector('.z-min').value),
                    capacity_max: Number(tr.querySelector('.z-max').value),
                    consumable_fee: Number(tr.querySelector('.z-fee').value),
                    is_active: tr.querySelector('.z-active').checked ? 1 : 0,
                };
                const res = await fetch('api/admin.php?action=update_zone', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload),
                });
                const out = await res.json();
                showToast(out.message || out.error);
            });
        });
    }

    // ---------- Users ----------
    async function loadUsers() {
        const res = await fetch('api/admin.php?action=users');
        const data = await res.json();
        if (!data.success) return;

        document.getElementById('adminUsersBody').innerHTML = (data.users || []).map(u => `
            <tr>
                <td><strong>${escapeHtml(u.full_name)}</strong></td>
                <td>${escapeHtml(u.email)}</td>
                <td>${escapeHtml(u.phone || '—')}</td>
                <td><span class="status-badge ${u.role === 'admin' ? 'status-pending' : 'status-checked_in'}">${escapeHtml(u.role)}</span></td>
                <td>${Number(u.is_verified) ? '<span style="color:var(--success);font-weight:700;">✓ Verified</span>' : '<span style="color:var(--sand);">Pending OTP</span>'}</td>
                <td>${u.reservations_count}</td>
                <td style="font-size:0.8rem;color:var(--text-muted);">${escapeHtml(u.created_at)}</td>
            </tr>
        `).join('');
    }

    // ---------- Email Logs ----------
    async function loadEmails() {
        const res = await fetch('api/admin.php?action=email_logs');
        const data = await res.json();
        if (!data.success) return;

        const tbody = document.getElementById('adminEmailsBody');
        const logs = data.logs || [];
        if (logs.length === 0) {
            tbody.innerHTML = `<tr><td colspan="5" style="text-align:center;color:var(--text-muted);padding:24px;">No emails logged yet.</td></tr>`;
            return;
        }
        tbody.innerHTML = logs.map(l => `
            <tr>
                <td style="font-size:0.8rem;color:var(--text-muted);">${escapeHtml(l.created_at)}</td>
                <td><strong>${escapeHtml(l.recipient_email)}</strong></td>
                <td>${escapeHtml(l.subject)}</td>
                <td>${l.otp_code ? `<code style="color:var(--sunset);font-size:1rem;font-weight:800;">${escapeHtml(l.otp_code)}</code>` : '—'}</td>
                <td><span class="status-badge status-confirmed">${escapeHtml(l.delivery_mode)} (${escapeHtml(l.status)})</span></td>
            </tr>
        `).join('');
    }

    function refreshAll() {
        loadDashboard();
        loadReservations();
        loadAdminMenu();
        loadAlbums();
        loadZones();
        loadUsers();
        loadEmails();
    }

    function openNewMenuModal() {
        document.getElementById('menuModalTitle').textContent = 'Add New Menu Item';
        document.getElementById('editItemId').value = '';
        document.getElementById('menuItemForm').reset();
        document.getElementById('editItemAvailable').checked = true;
        document.getElementById('editItemPhotoPreviewWrap').style.display = 'none';
        openModal('menuModal');
    }

    document.addEventListener('DOMContentLoaded', () => {
        refreshAll();

        // Dedicated Admin Header nav switching
        document.querySelectorAll('[data-admin-tab]').forEach(btn => {
            btn.addEventListener('click', () => switchAdminTab(btn.dataset.adminTab));
        });

        document.getElementById('adminMobileMenuBtn')?.addEventListener('click', () => {
            const btn = document.getElementById('adminMobileMenuBtn');
            const nav = document.getElementById('adminNavLinks');
            const isOpen = nav?.classList.toggle('open');
            btn?.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
            const icon = btn?.querySelector('.menu-btn-icon');
            if (icon) icon.textContent = isOpen ? '✕' : '☰';
        });

        // Quick action shortcuts
        document.getElementById('quickAddMenuBtn')?.addEventListener('click', () => {
            switchAdminTab('menu');
            openNewMenuModal();
        });
        document.getElementById('quickAddAlbumBtn')?.addEventListener('click', () => {
            switchAdminTab('albums');
            document.getElementById('uploadAlbumFiles')?.focus();
        });

        document.querySelectorAll('[data-close-modal]').forEach(btn => {
            btn.addEventListener('click', () => closeModal(btn.dataset.closeModal));
        });

        // Reservation filters
        document.getElementById('resFilterStatus').addEventListener('change', loadReservations);
        document.getElementById('resFilterDate').addEventListener('change', loadReservations);
        document.getElementById('resFilterSearch').addEventListener('input', loadReservations);
        document.getElementById('resFilterReset').addEventListener('click', () => {
            document.getElementById('resFilterStatus').value = '';
            document.getElementById('resFilterDate').value = '';
            document.getElementById('resFilterSearch').value = '';
            loadReservations();
        });

        // Reservation status submit
        document.getElementById('statusUpdateForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            const res = await fetch('api/reservations.php?action=update_status', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    action: 'update_status',
                    id: Number(document.getElementById('modalResId').value),
                    status: document.getElementById('modalResStatus').value,
                    admin_notes: document.getElementById('modalResNotes').value.trim(),
                }),
            });
            const out = await res.json();
            showToast(out.message || out.error);
            if (out.success) {
                closeModal('statusModal');
                loadDashboard();
                loadReservations();
                loadEmails();
            }
        });

        // Menu filter & Add/Edit with Dish Photo Upload (FormData)
        document.getElementById('menuFilterCategory').addEventListener('change', renderAdminMenuTable);
        document.getElementById('menuFilterSearch').addEventListener('input', renderAdminMenuTable);
        document.getElementById('openAddMenuModalBtn').addEventListener('click', openNewMenuModal);
        document.getElementById('openAddCategoryModalBtn').addEventListener('click', () => {
            document.getElementById('categoryCreateForm').reset();
            openModal('categoryModal');
        });

        document.getElementById('editItemPhoto').addEventListener('change', (e) => {
            const file = e.target.files?.[0];
            const wrap = document.getElementById('editItemPhotoPreviewWrap');
            const img = document.getElementById('editItemPhotoPreview');
            if (file) {
                img.src = URL.createObjectURL(file);
                wrap.style.display = 'block';
            }
        });

        document.getElementById('menuItemForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            const id = Number(document.getElementById('editItemId').value || 0);
            const action = id > 0 ? 'update_item' : 'create_item';
            const btn = document.getElementById('saveMenuItemBtn');
            btn.disabled = true;
            btn.textContent = 'Saving...';

            try {
                const fd = new FormData();
                fd.append('action', action);
                if (id > 0) fd.append('id', String(id));
                fd.append('category_id', document.getElementById('editItemCategory').value);
                fd.append('name', document.getElementById('editItemName').value.trim());
                fd.append('price', document.getElementById('editItemPrice').value);
                fd.append('serving_size', document.getElementById('editItemServing').value.trim() || 'Solo');
                fd.append('description', document.getElementById('editItemDesc').value.trim());
                fd.append('is_bestseller', document.getElementById('editItemBestseller').checked ? '1' : '0');
                fd.append('is_available', document.getElementById('editItemAvailable').checked ? '1' : '0');

                const photoFile = document.getElementById('editItemPhoto').files?.[0];
                if (photoFile) {
                    fd.append('image', photoFile);
                }

                const res = await fetch(`api/menu.php?action=${action}`, {
                    method: 'POST',
                    body: fd,
                });
                const out = await res.json();
                showToast(out.message || out.error);
                if (out.success) {
                    closeModal('menuModal');
                    loadAdminMenu();
                    loadDashboard();
                }
            } finally {
                btn.disabled = false;
                btn.textContent = 'Save Menu Item';
            }
        });

        // Create New Menu Category
        document.getElementById('categoryCreateForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            const fd = new FormData();
            fd.append('action', 'create_category');
            fd.append('name', document.getElementById('newCatName').value.trim());
            fd.append('group_type', document.getElementById('newCatGroup').value);
            fd.append('description', document.getElementById('newCatDesc').value.trim());
            const cover = document.getElementById('newCatPhoto').files?.[0];
            if (cover) fd.append('image', cover);

            const res = await fetch('api/menu.php?action=create_category', {
                method: 'POST',
                body: fd,
            });
            const out = await res.json();
            showToast(out.message || out.error);
            if (out.success) {
                closeModal('categoryModal');
                loadAdminMenu();
            }
        });

        // Album photo previews & multi-file upload
        document.getElementById('uploadAlbumFiles').addEventListener('change', (e) => {
            const files = Array.from(e.target.files || []);
            const wrap = document.getElementById('albumPreviewWrap');
            const strip = document.getElementById('albumPreviewStrip');
            if (!files.length) {
                wrap.style.display = 'none';
                strip.innerHTML = '';
                return;
            }
            strip.innerHTML = files.map(f => `<img src="${URL.createObjectURL(f)}" alt="${escapeHtml(f.name)}" title="${escapeHtml(f.name)}">`).join('');
            wrap.style.display = 'block';
        });

        document.getElementById('albumUploadForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            const files = document.getElementById('uploadAlbumFiles').files;
            const alertBox = document.getElementById('albumUploadAlert');
            const btn = document.getElementById('albumUploadSubmitBtn');
            if (!files || !files.length) {
                alertBox.innerHTML = `<div class="alert alert-error">Please select at least one photo.</div>`;
                return;
            }

            btn.disabled = true;
            btn.textContent = 'Uploading...';
            alertBox.innerHTML = '';

            try {
                const fd = new FormData();
                fd.append('action', 'upload_album_photo');
                fd.append('album', document.getElementById('uploadAlbumTarget').value);
                for (const f of files) {
                    fd.append('photos[]', f);
                }

                const res = await fetch('api/admin.php?action=upload_album_photo', {
                    method: 'POST',
                    body: fd,
                });
                const out = await res.json();
                alertBox.innerHTML = `<div class="alert alert-${out.success ? 'success' : 'error'}">${escapeHtml(out.message || out.error)}</div>`;
                if (out.success) {
                    document.getElementById('albumUploadForm').reset();
                    document.getElementById('albumPreviewWrap').style.display = 'none';
                    document.getElementById('albumPreviewStrip').innerHTML = '';
                    showToast(out.message);
                    loadAlbums();
                    loadDashboard();
                }
            } finally {
                btn.disabled = false;
                btn.textContent = 'Upload Photo(s) to Album';
            }
        });

        document.getElementById('refreshAllBtn')?.addEventListener('click', () => {
            refreshAll();
            showToast('Admin console refreshed');
        });

        document.querySelectorAll('.js-admin-logout, #adminLogoutBtn').forEach(btn => {
            btn.addEventListener('click', async () => {
                await fetch('api/auth.php?action=logout', { method: 'POST' });
                window.location.href = 'auth.php';
            });
        });
    });
})();
