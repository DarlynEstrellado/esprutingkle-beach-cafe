/**
 * Esprutingkle Beach Cafe — Admin Operations Dashboard JS
 */

(() => {
    let allCategories = [];
    let allMenuItems = [];
    let allReservations = [];

    const peso = (v) => '₱' + Number(v || 0).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const escapeHtml = (s) => String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');

    function showToast(msg) {
        const t = document.getElementById('toast');
        t.textContent = msg;
        t.classList.add('show');
        clearTimeout(t._t);
        t._t = setTimeout(() => t.classList.remove('show'), 3200);
    }

    function openModal(id) { document.getElementById(id).classList.add('open'); }
    function closeModal(id) { document.getElementById(id).classList.remove('open'); }

    // ---------- Dashboard KPIs ----------
    async function loadDashboard() {
        const res = await fetch('api/admin.php?action=dashboard');
        const data = await res.json();
        if (!data.success) return;
        const k = data.kpis;
        document.getElementById('kpiPending').textContent = k.pending_reservations;
        document.getElementById('kpiToday').textContent = k.today_reservations;
        document.getElementById('kpiTodayGuests').textContent = `${k.today_guests} guests expected today`;
        document.getElementById('kpiCustomers').textContent = k.verified_customers;
        document.getElementById('kpiRevenue').textContent = peso(k.preorder_revenue);
        document.getElementById('kpiMenuCount').textContent = `${k.available_menu_items} / ${k.total_menu_items} menu items active`;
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
        filterSel.innerHTML = `<option value="all">All 22 Menu Categories (${allMenuItems.length})</option>` +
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

        const tbody = document.getElementById('adminMenuBody');
        tbody.innerHTML = rows.map(it => `
            <tr>
                <td>
                    <div style="display:flex;align-items:center;gap:10px;">
                        <img src="${escapeHtml(it.image_path)}" alt="" style="width:48px;height:40px;object-fit:cover;border-radius:8px;">
                        <div>
                            <strong>${escapeHtml(it.name)}</strong> ${it.is_bestseller ? '<span style="color:var(--sand);">★</span>' : ''}<br>
                            <span style="font-size:0.78rem;color:var(--text-muted);">${escapeHtml(it.description || '')}</span>
                        </div>
                    </div>
                </td>
                <td>${escapeHtml(it.category_name)}</td>
                <td>${escapeHtml(it.serving_size || 'Solo')}</td>
                <td><strong style="color:var(--sand);">${peso(it.price)}</strong></td>
                <td>
                    <span class="status-badge ${it.is_available ? 'status-confirmed' : 'status-cancelled'}">
                        ${it.is_available ? 'Available' : 'Sold Out'}
                    </span>
                </td>
                <td>
                    <div style="display:flex;gap:6px;flex-wrap:wrap;">
                        <button type="button" class="btn btn-outline btn-sm" data-edit-item="${it.id}">Edit</button>
                        <button type="button" class="btn btn-outline btn-sm" data-toggle-item="${it.id}">${it.is_available ? 'Mark Sold Out' : 'Restock'}</button>
                        <button type="button" class="btn btn-danger btn-sm" data-del-item="${it.id}">Delete</button>
                    </div>
                </td>
            </tr>
        `).join('');

        tbody.querySelectorAll('[data-edit-item]').forEach(btn => {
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
                openModal('menuModal');
            });
        });

        tbody.querySelectorAll('[data-toggle-item]').forEach(btn => {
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

        tbody.querySelectorAll('[data-del-item]').forEach(btn => {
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
            tbody.innerHTML = `<tr><td colspan="5" style="text-align:center;color:var(--text-muted);padding:24px;">No emails logged yet. Register a Gmail account or confirm a reservation to see logs here.</td></tr>`;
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
        loadZones();
        loadUsers();
        loadEmails();
    }

    document.addEventListener('DOMContentLoaded', () => {
        refreshAll();

        // Tab switch
        document.querySelectorAll('#adminTabs .pill-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                document.querySelectorAll('#adminTabs .pill-btn').forEach(b => b.classList.remove('active'));
                btn.classList.add('active');
                document.querySelectorAll('.admin-tab-panel').forEach(p => p.style.display = 'none');
                document.getElementById('panel-' + btn.dataset.tab).style.display = 'block';
            });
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

        // Menu filter & Add/Edit submit
        document.getElementById('menuFilterCategory').addEventListener('change', renderAdminMenuTable);
        document.getElementById('menuFilterSearch').addEventListener('input', renderAdminMenuTable);
        document.getElementById('openAddMenuModalBtn').addEventListener('click', () => {
            document.getElementById('menuModalTitle').textContent = 'Add New Menu Item';
            document.getElementById('editItemId').value = '';
            document.getElementById('menuItemForm').reset();
            document.getElementById('editItemAvailable').checked = true;
            openModal('menuModal');
        });

        document.getElementById('menuItemForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            const id = Number(document.getElementById('editItemId').value || 0);
            const action = id > 0 ? 'update_item' : 'create_item';
            const payload = {
                action,
                id,
                category_id: Number(document.getElementById('editItemCategory').value),
                name: document.getElementById('editItemName').value.trim(),
                price: Number(document.getElementById('editItemPrice').value),
                serving_size: document.getElementById('editItemServing').value.trim() || 'Solo',
                description: document.getElementById('editItemDesc').value.trim(),
                is_bestseller: document.getElementById('editItemBestseller').checked ? 1 : 0,
                is_available: document.getElementById('editItemAvailable').checked ? 1 : 0,
            };
            const res = await fetch(`api/menu.php?action=${action}`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload),
            });
            const out = await res.json();
            showToast(out.message || out.error);
            if (out.success) {
                closeModal('menuModal');
                loadAdminMenu();
                loadDashboard();
            }
        });

        document.getElementById('refreshAllBtn').addEventListener('click', () => {
            refreshAll();
            showToast('Dashboard refreshed');
        });

        document.getElementById('adminLogoutBtn')?.addEventListener('click', async () => {
            await fetch('api/auth.php?action=logout', { method: 'POST' });
            window.location.href = 'index.php';
        });
    });
})();
