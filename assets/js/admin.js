/**
 * Esprutingkle Beach Cafe — Dedicated Admin Operations Console JS
 * Manages Reservations, Menu Items & Categories (with Photo Upload),
 * Photo Albums (CUSTOMERS_ALBUM & SCENERY), Beach Spaces, Customers & Outbox.
 */

(() => {
    let allCategories = [];
    let allMenuItems = [];
    let allReservations = [];
    let activeReceiptRes = null;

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
            const itemQtyCount = (r.items || []).reduce((acc, it) => acc + Number(it.quantity || 0), 0);
            const itemBadge = itemQtyCount > 0
                ? `${itemQtyCount} ${itemQtyCount === 1 ? 'item' : 'items'}`
                : 'Order at cafe';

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
                        <div class="receipt-cell">
                            <div class="receipt-cell-head">
                                <strong class="receipt-cell-total">${peso(totalDue)}</strong>
                                <span class="chip">${escapeHtml(itemBadge)}</span>
                            </div>
                            <div class="receipt-cell-actions">
                                <button type="button" class="btn btn-outline btn-sm" data-view-receipt="${r.id}">🧾 View Receipt</button>
                                <button type="button" class="btn btn-primary btn-sm" data-download-receipt="${r.id}">⬇ Download</button>
                            </div>
                            ${r.special_requests ? `<div class="receipt-cell-note">📝 Special note included</div>` : ''}
                        </div>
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

        tbody.querySelectorAll('[data-view-receipt]').forEach(btn => {
            btn.addEventListener('click', () => {
                const r = allReservations.find(x => x.id === Number(btn.dataset.viewReceipt));
                if (r) openReceiptModal(r);
            });
        });

        tbody.querySelectorAll('[data-download-receipt]').forEach(btn => {
            btn.addEventListener('click', () => {
                const r = allReservations.find(x => x.id === Number(btn.dataset.downloadReceipt));
                if (r) downloadReceiptPng(r);
            });
        });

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
                if (typeof window.refreshNotifications === 'function') {
                    window.refreshNotifications();
                }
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

    // ---------- Official Reservation Receipt (View, Download PNG & Print/PDF) ----------
    function computeReceiptTotals(r) {
        const foodSubtotal = Number(r.preorder_total || 0);
        const consumableFee = Number(r.consumable_fee || 0);
        const creditApplied = (consumableFee > 0 && foodSubtotal > 0) ? Math.min(consumableFee, foodSubtotal) : 0;
        const totalDue = Number(r.total_amount_due ?? Math.max(consumableFee, foodSubtotal));
        return { foodSubtotal, consumableFee, creditApplied, totalDue };
    }

    function buildReceiptHtml(r) {
        const { foodSubtotal, consumableFee, creditApplied, totalDue } = computeReceiptTotals(r);
        const items = r.items || [];
        const statusLabel = String(r.status || 'pending').replace('_', ' ').toUpperCase();

        const itemsRowsHtml = items.length > 0
            ? items.map(it => `
                <tr>
                    <td class="rcp-qty">${Number(it.quantity || 1)}×</td>
                    <td class="rcp-item">
                        <div>${escapeHtml(it.item_name)}</div>
                        ${Number(it.quantity) > 1 ? `<small>${peso(it.unit_price)} each</small>` : ''}
                    </td>
                    <td class="rcp-amt">${peso(it.subtotal)}</td>
                </tr>
            `).join('')
            : `<tr><td colspan="3" class="rcp-empty">No pre-ordered food items — guest will order at the cafe.</td></tr>`;

        return `
            <div class="receipt-paper">
                <div class="receipt-paper-head">
                    <div class="receipt-brand-badge">E</div>
                    <h3>Esprutingkle Beach Cafe</h3>
                    <p>Villavert - Jimenez, Hamtic, Antique</p>
                    <p>09209384106 • esprutingkle@yahoo.com.ph</p>
                    <div class="receipt-official-pill">OFFICIAL RESERVATION RECEIPT</div>
                </div>

                <div class="receipt-meta-grid">
                    <div>
                        <span>Reference No.</span>
                        <strong style="color:var(--sunset);">${escapeHtml(r.reference_code)}</strong>
                    </div>
                    <div>
                        <span>Status</span>
                        <span class="status-badge status-${escapeHtml(r.status)}">${escapeHtml(statusLabel)}</span>
                    </div>
                    <div>
                        <span>Customer</span>
                        <strong>${escapeHtml(r.customer_name)}</strong>
                        <small>${escapeHtml(r.customer_email)}</small>
                        <small>📞 ${escapeHtml(r.contact_phone || '—')}</small>
                    </div>
                    <div>
                        <span>Reservation Details</span>
                        <strong>${escapeHtml(r.zone_name)}</strong>
                        <small>📅 ${escapeHtml(r.reservation_date)} • ${escapeHtml(r.time_slot)}</small>
                        <small>👥 ${Number(r.guests_count || 1)} Guests${r.occasion ? ` • ${escapeHtml(r.occasion)}` : ''}</small>
                    </div>
                </div>

                <div class="receipt-section-label">Itemized Pre-Order (${items.reduce((s, i) => s + Number(i.quantity || 0), 0)} items)</div>
                <table class="receipt-items-table">
                    <thead>
                        <tr>
                            <th style="width:46px;">Qty</th>
                            <th>Dish / Drink</th>
                            <th style="text-align:right;width:104px;">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${itemsRowsHtml}
                    </tbody>
                </table>

                <div class="receipt-totals">
                    <div class="receipt-sum-row">
                        <span>Pre-Order Food Subtotal</span>
                        <strong>${peso(foodSubtotal)}</strong>
                    </div>
                    ${consumableFee > 0 ? `
                        <div class="receipt-sum-row">
                            <span>${escapeHtml(r.zone_name)} Fee (Consumable)</span>
                            <strong>${peso(consumableFee)}</strong>
                        </div>
                    ` : ''}
                    ${creditApplied > 0 ? `
                        <div class="receipt-sum-row" style="color:var(--success);">
                            <span>Consumable Credit Applied</span>
                            <strong>-${peso(creditApplied)}</strong>
                        </div>
                    ` : ''}
                </div>

                <div class="receipt-total-bar">
                    <div>
                        <span>TOTAL AMOUNT TO PAY</span>
                        <small>${consumableFee > 0 ? 'Includes zone consumable minimum' : 'Free beachfront seating'}</small>
                    </div>
                    <strong>${peso(totalDue)}</strong>
                </div>

                ${r.special_requests ? `
                    <div class="receipt-note-box">
                        <strong>Guest Special Request:</strong> ${escapeHtml(r.special_requests)}
                    </div>
                ` : ''}
                ${r.admin_notes ? `
                    <div class="receipt-note-box" style="background:rgba(168,218,220,0.22);border-color:var(--aqua);">
                        <strong>Cafe Note:</strong> ${escapeHtml(r.admin_notes)}
                    </div>
                ` : ''}

                <div class="receipt-paper-foot">
                    Thank you for reserving with Esprutingkle Beach Cafe!<br>
                    <span>Booked: ${escapeHtml(r.created_at || r.reservation_date)}</span>
                </div>
            </div>
        `;
    }

    function openReceiptModal(r) {
        activeReceiptRes = r;
        document.getElementById('receiptModalBody').innerHTML = buildReceiptHtml(r);
        openModal('receiptModal');
    }

    function wrapCanvasLines(ctx, text, maxWidth) {
        const words = String(text || '').split(/\s+/).filter(Boolean);
        if (!words.length) return [''];
        const lines = [];
        let cur = words[0];
        for (let i = 1; i < words.length; i++) {
            const next = cur + ' ' + words[i];
            if (ctx.measureText(next).width <= maxWidth) {
                cur = next;
            } else {
                lines.push(cur);
                cur = words[i];
            }
        }
        lines.push(cur);
        return lines;
    }

    function downloadReceiptPng(r) {
        const { foodSubtotal, consumableFee, creditApplied, totalDue } = computeReceiptTotals(r);
        const items = r.items || [];
        const W = 740;
        const pad = 42;
        const scale = 2;

        // Pre-measure dynamic height using an offscreen canvas context
        const measureCanvas = document.createElement('canvas');
        const mCtx = measureCanvas.getContext('2d');
        mCtx.font = '600 15px Poppins, Arial, sans-serif';

        const preparedItems = items.map(it => {
            const nameLines = wrapCanvasLines(mCtx, it.item_name, W - pad * 2 - 190);
            const hasUnitSub = Number(it.quantity) > 1;
            const rowH = nameLines.length * 20 + (hasUnitSub ? 17 : 0) + 14;
            return { ...it, nameLines, hasUnitSub, rowH };
        });

        mCtx.font = '400 13px Poppins, Arial, sans-serif';
        const reqLines = r.special_requests ? wrapCanvasLines(mCtx, 'Guest Request: ' + r.special_requests, W - pad * 2 - 24) : [];
        const noteLines = r.admin_notes ? wrapCanvasLines(mCtx, 'Cafe Note: ' + r.admin_notes, W - pad * 2 - 24) : [];

        let totalH = 165; // Navy header
        totalH += 168; // Meta info block
        totalH += 44;  // Items header
        totalH += preparedItems.length > 0 ? preparedItems.reduce((s, it) => s + it.rowH, 0) : 44;
        totalH += 30;  // Divider + padding
        totalH += 28;  // Food subtotal
        if (consumableFee > 0) totalH += 26;
        if (creditApplied > 0) totalH += 26;
        totalH += 92;  // Total dark bar
        if (reqLines.length) totalH += reqLines.length * 18 + 26;
        if (noteLines.length) totalH += noteLines.length * 18 + 26;
        totalH += 86;  // Footer

        const canvas = document.createElement('canvas');
        canvas.width = W * scale;
        canvas.height = totalH * scale;
        const ctx = canvas.getContext('2d');
        ctx.scale(scale, scale);

        const drawRoundRect = (x, y, w, h, rad) => {
            ctx.beginPath();
            ctx.moveTo(x + rad, y);
            ctx.arcTo(x + w, y, x + w, y + h, rad);
            ctx.arcTo(x + w, y + h, x, y + h, rad);
            ctx.arcTo(x, y + h, x, y, rad);
            ctx.arcTo(x, y, x + w, y, rad);
            ctx.closePath();
        };

        // Ivory Paper Background
        ctx.fillStyle = '#FFFDF5';
        ctx.fillRect(0, 0, W, totalH);

        // Outer gold border
        ctx.strokeStyle = '#D8C18A';
        ctx.lineWidth = 4;
        ctx.strokeRect(10, 10, W - 20, totalH - 20);

        // Navy Header Banner
        ctx.fillStyle = '#1F3440';
        ctx.fillRect(10, 10, W - 20, 148);

        // Gold accent stripe
        ctx.fillStyle = '#D8C18A';
        ctx.fillRect(10, 154, W - 20, 4);

        // Header Text
        ctx.textAlign = 'center';
        ctx.fillStyle = '#FFFDF5';
        ctx.font = '700 28px Georgia, "DM Serif Display", serif';
        ctx.fillText('Esprutingkle Beach Cafe', W / 2, 56);

        ctx.fillStyle = '#EFE4D3';
        ctx.font = '400 13px Poppins, Arial, sans-serif';
        ctx.fillText('Villavert - Jimenez, Hamtic, Antique', W / 2, 80);
        ctx.fillText('09209384106  •  esprutingkle@yahoo.com.ph', W / 2, 99);

        // Official Receipt Pill
        drawRoundRect(W / 2 - 125, 114, 250, 26, 13);
        ctx.fillStyle = 'rgba(168, 218, 220, 0.22)';
        ctx.fill();
        ctx.strokeStyle = '#A8DADC';
        ctx.lineWidth = 1;
        ctx.stroke();
        ctx.fillStyle = '#A8DADC';
        ctx.font = '700 11px Poppins, Arial, sans-serif';
        ctx.fillText('OFFICIAL RESERVATION RECEIPT', W / 2, 131);

        // Meta Info Section
        let y = 186;
        ctx.textAlign = 'left';

        // Left column: Ref + Customer
        ctx.fillStyle = '#6C7D87';
        ctx.font = '700 11px Poppins, Arial, sans-serif';
        ctx.fillText('REFERENCE CODE', pad, y);
        ctx.fillStyle = '#B8762E';
        ctx.font = '700 18px Poppins, Arial, sans-serif';
        ctx.fillText(String(r.reference_code || ''), pad, y + 22);

        ctx.fillStyle = '#6C7D87';
        ctx.font = '700 11px Poppins, Arial, sans-serif';
        ctx.fillText('CUSTOMER', pad, y + 54);
        ctx.fillStyle = '#1F3440';
        ctx.font = '700 15px Poppins, Arial, sans-serif';
        ctx.fillText(String(r.customer_name || ''), pad, y + 74);
        ctx.fillStyle = '#536570';
        ctx.font = '400 13px Poppins, Arial, sans-serif';
        ctx.fillText(String(r.customer_email || ''), pad, y + 93);
        ctx.fillText('Phone: ' + String(r.contact_phone || '—'), pad, y + 111);

        // Right column: Status + Reservation Details
        const col2 = W / 2 + 24;
        ctx.fillStyle = '#6C7D87';
        ctx.font = '700 11px Poppins, Arial, sans-serif';
        ctx.fillText('STATUS', col2, y);
        ctx.fillStyle = '#1F3440';
        ctx.font = '700 15px Poppins, Arial, sans-serif';
        ctx.fillText(String(r.status || 'pending').replace('_', ' ').toUpperCase(), col2, y + 21);

        ctx.fillStyle = '#6C7D87';
        ctx.font = '700 11px Poppins, Arial, sans-serif';
        ctx.fillText('BEACH SPACE & SCHEDULE', col2, y + 54);
        ctx.fillStyle = '#1F3440';
        ctx.font = '700 14px Poppins, Arial, sans-serif';
        ctx.fillText(String(r.zone_name || ''), col2, y + 74);
        ctx.fillStyle = '#536570';
        ctx.font = '400 13px Poppins, Arial, sans-serif';
        ctx.fillText(`${r.reservation_date || ''} • ${r.time_slot || ''}`, col2, y + 93);
        ctx.fillText(`${Number(r.guests_count || 1)} Guests${r.occasion ? ' • ' + r.occasion : ''}`, col2, y + 111);

        y += 136;

        // Dashed Divider
        ctx.setLineDash([6, 5]);
        ctx.strokeStyle = '#D8C18A';
        ctx.lineWidth = 1.5;
        ctx.beginPath();
        ctx.moveTo(pad, y);
        ctx.lineTo(W - pad, y);
        ctx.stroke();
        ctx.setLineDash([]);

        // Items Table Header
        y += 26;
        ctx.fillStyle = '#EFE4D3';
        drawRoundRect(pad, y - 16, W - pad * 2, 28, 6);
        ctx.fill();

        ctx.fillStyle = '#1F3440';
        ctx.font = '700 12px Poppins, Arial, sans-serif';
        ctx.textAlign = 'left';
        ctx.fillText('QTY', pad + 10, y + 2);
        ctx.fillText('PRE-ORDERED DISH / DRINK', pad + 64, y + 2);
        ctx.textAlign = 'right';
        ctx.fillText('AMOUNT', W - pad - 10, y + 2);

        y += 30;

        // Item Rows
        if (preparedItems.length === 0) {
            ctx.textAlign = 'center';
            ctx.fillStyle = '#6C7D87';
            ctx.font = '400 14px Poppins, Arial, sans-serif';
            ctx.fillText('No pre-ordered food items — guest will order at the cafe.', W / 2, y + 12);
            y += 42;
        } else {
            preparedItems.forEach((it) => {
                ctx.textAlign = 'left';
                ctx.fillStyle = '#1F3440';
                ctx.font = '700 14px Poppins, Arial, sans-serif';
                ctx.fillText(`${Number(it.quantity || 1)}×`, pad + 10, y + 4);

                ctx.font = '600 15px Poppins, Arial, sans-serif';
                it.nameLines.forEach((ln, idx) => {
                    ctx.fillText(ln, pad + 64, y + 4 + idx * 20);
                });
                if (it.hasUnitSub) {
                    ctx.fillStyle = '#6C7D87';
                    ctx.font = '400 12px Poppins, Arial, sans-serif';
                    ctx.fillText(`${peso(it.unit_price)} each`, pad + 64, y + 4 + it.nameLines.length * 20);
                }

                ctx.textAlign = 'right';
                ctx.fillStyle = '#1F3440';
                ctx.font = '700 14px Poppins, Arial, sans-serif';
                ctx.fillText(peso(it.subtotal), W - pad - 10, y + 4);

                y += it.rowH;
                ctx.strokeStyle = 'rgba(216, 193, 138, 0.35)';
                ctx.lineWidth = 1;
                ctx.beginPath();
                ctx.moveTo(pad, y - 10);
                ctx.lineTo(W - pad, y - 10);
                ctx.stroke();
            });
        }

        // Totals Divider
        y += 6;
        ctx.setLineDash([6, 5]);
        ctx.strokeStyle = '#D8C18A';
        ctx.lineWidth = 1.5;
        ctx.beginPath();
        ctx.moveTo(pad, y);
        ctx.lineTo(W - pad, y);
        ctx.stroke();
        ctx.setLineDash([]);

        y += 26;
        const drawSumLine = (label, val, color = '#1F3440') => {
            ctx.textAlign = 'left';
            ctx.fillStyle = '#536570';
            ctx.font = '500 14px Poppins, Arial, sans-serif';
            ctx.fillText(label, pad + 6, y);
            ctx.textAlign = 'right';
            ctx.fillStyle = color;
            ctx.font = '700 14px Poppins, Arial, sans-serif';
            ctx.fillText(val, W - pad - 6, y);
            y += 26;
        };

        drawSumLine('Pre-Order Food Subtotal', peso(foodSubtotal));
        if (consumableFee > 0) {
            drawSumLine(`${r.zone_name} Fee (Consumable)`, peso(consumableFee));
        }
        if (creditApplied > 0) {
            drawSumLine('Consumable Credit Applied', '-' + peso(creditApplied), '#2A7B57');
        }

        // Total Due Navy Box
        y += 6;
        drawRoundRect(pad, y, W - pad * 2, 64, 12);
        ctx.fillStyle = '#1F3440';
        ctx.fill();
        ctx.strokeStyle = '#D8C18A';
        ctx.lineWidth = 1.5;
        ctx.stroke();

        ctx.textAlign = 'left';
        ctx.fillStyle = '#EFE4D3';
        ctx.font = '700 13px Poppins, Arial, sans-serif';
        ctx.fillText('TOTAL AMOUNT TO PAY', pad + 18, y + 28);
        ctx.fillStyle = '#A8DADC';
        ctx.font = '400 11.5px Poppins, Arial, sans-serif';
        ctx.fillText(consumableFee > 0 ? 'Includes zone consumable minimum' : 'Free beachfront seating', pad + 18, y + 48);

        ctx.textAlign = 'right';
        ctx.fillStyle = '#D8C18A';
        ctx.font = '700 26px Poppins, Arial, sans-serif';
        ctx.fillText(peso(totalDue), W - pad - 18, y + 41);

        y += 82;

        // Special Request & Cafe Note boxes
        const drawNoteBox = (lines, bg, border) => {
            const boxH = lines.length * 18 + 18;
            drawRoundRect(pad, y, W - pad * 2, boxH, 8);
            ctx.fillStyle = bg;
            ctx.fill();
            ctx.strokeStyle = border;
            ctx.lineWidth = 1;
            ctx.stroke();
            ctx.textAlign = 'left';
            ctx.fillStyle = '#1F3440';
            ctx.font = '500 13px Poppins, Arial, sans-serif';
            lines.forEach((ln, idx) => {
                ctx.fillText(ln, pad + 12, y + 21 + idx * 18);
            });
            y += boxH + 10;
        };

        if (reqLines.length) drawNoteBox(reqLines, '#FBF3E4', '#D8C18A');
        if (noteLines.length) drawNoteBox(noteLines, '#EAF6F7', '#A8DADC');

        // Footer
        y += 16;
        ctx.textAlign = 'center';
        ctx.fillStyle = '#1F3440';
        ctx.font = '600 13px Poppins, Arial, sans-serif';
        ctx.fillText('Thank you for reserving with Esprutingkle Beach Cafe!', W / 2, y);
        ctx.fillStyle = '#6C7D87';
        ctx.font = '400 11.5px Poppins, Arial, sans-serif';
        ctx.fillText(`Generated on ${new Date().toLocaleString('en-PH')} • Open Daily 7:00 AM – 10:00 PM`, W / 2, y + 20);

        const link = document.createElement('a');
        link.download = `Esprutingkle-Receipt-${r.reference_code || 'booking'}.png`;
        link.href = canvas.toDataURL('image/png');
        document.body.appendChild(link);
        link.click();
        link.remove();
        showToast(`Receipt downloaded for ${r.reference_code}`);
    }

    function printReceipt(r) {
        const win = window.open('', '_blank', 'width=620,height=820');
        if (!win) {
            showToast('Pop-up blocked — use Download Receipt instead.');
            return;
        }
        win.document.write(`<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><title>Receipt ${escapeHtml(r.reference_code)}</title>
<style>
  body { font-family: 'Segoe UI', Arial, sans-serif; background: #f4f1ea; margin: 0; padding: 24px; color: #1F3440; }
  .receipt-paper { max-width: 540px; margin: 0 auto; background: #FFFDF5; border: 2px solid #D8C18A; border-radius: 14px; overflow: hidden; }
  .receipt-paper-head { background: #1F3440; color: #FFFDF5; text-align: center; padding: 20px 18px; border-bottom: 3px solid #D8C18A; }
  .receipt-brand-badge { display: none; }
  .receipt-paper-head h3 { margin: 0 0 4px; font-family: Georgia, serif; font-size: 1.45rem; }
  .receipt-paper-head p { margin: 2px 0; font-size: 0.8rem; color: #EFE4D3; }
  .receipt-official-pill { display: inline-block; margin-top: 10px; padding: 4px 12px; border-radius: 999px; border: 1px solid #A8DADC; color: #A8DADC; font-size: 0.7rem; font-weight: 700; letter-spacing: 0.06em; }
  .receipt-meta-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; padding: 16px 20px; border-bottom: 1.5px dashed #D8C18A; font-size: 0.82rem; }
  .receipt-meta-grid span { display: block; font-size: 0.68rem; font-weight: 700; text-transform: uppercase; color: #6C7D87; margin-bottom: 2px; }
  .receipt-meta-grid small { display: block; color: #536570; font-size: 0.76rem; }
  .receipt-section-label { padding: 12px 20px 6px; font-size: 0.74rem; font-weight: 700; text-transform: uppercase; color: #6C7D87; }
  .receipt-items-table { width: 100%; border-collapse: collapse; font-size: 0.84rem; }
  .receipt-items-table th { background: #EFE4D3; text-align: left; padding: 7px 14px; font-size: 0.72rem; text-transform: uppercase; }
  .receipt-items-table td { padding: 8px 14px; border-bottom: 1px solid #EFE4D3; vertical-align: top; }
  .rcp-qty { font-weight: 700; }
  .rcp-item small { display: block; color: #6C7D87; font-size: 0.74rem; }
  .rcp-amt { text-align: right; font-weight: 700; white-space: nowrap; }
  .rcp-empty { text-align: center; color: #6C7D87; padding: 16px !important; }
  .receipt-totals { padding: 12px 20px; border-top: 1.5px dashed #D8C18A; }
  .receipt-sum-row { display: flex; justify-content: space-between; font-size: 0.84rem; margin-bottom: 5px; }
  .receipt-total-bar { margin: 4px 20px 14px; padding: 13px 16px; background: #1F3440; color: #FFFDF5; border-radius: 10px; display: flex; justify-content: space-between; align-items: center; }
  .receipt-total-bar span { display: block; font-size: 0.74rem; font-weight: 700; letter-spacing: 0.04em; color: #EFE4D3; }
  .receipt-total-bar small { font-size: 0.7rem; color: #A8DADC; }
  .receipt-total-bar strong { font-size: 1.35rem; color: #D8C18A; }
  .receipt-note-box { margin: 0 20px 10px; padding: 9px 12px; border-radius: 8px; background: #FBF3E4; border: 1px solid #D8C18A; font-size: 0.78rem; }
  .receipt-paper-foot { text-align: center; padding: 12px 18px 18px; font-size: 0.76rem; color: #536570; }
  .status-badge { display: inline-block; padding: 2px 8px; border-radius: 999px; font-size: 0.7rem; font-weight: 700; background: #EFE4D3; color: #1F3440; }
  @media print { body { background: #fff; padding: 0; } .receipt-paper { border-width: 1px; } }
</style></head><body>${buildReceiptHtml(r)}</body></html>`);
        win.document.close();
        win.focus();
        setTimeout(() => win.print(), 250);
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
        if (typeof window.refreshNotifications === 'function') {
            window.refreshNotifications();
        }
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
        document.querySelectorAll('.modal-backdrop').forEach(backdrop => {
            backdrop.addEventListener('click', (e) => {
                if (e.target === backdrop) backdrop.classList.remove('open');
            });
        });

        document.getElementById('receiptDownloadBtn')?.addEventListener('click', () => {
            if (activeReceiptRes) downloadReceiptPng(activeReceiptRes);
        });
        document.getElementById('receiptPrintBtn')?.addEventListener('click', () => {
            if (activeReceiptRes) printReceipt(activeReceiptRes);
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
                if (typeof window.refreshNotifications === 'function') {
                    window.refreshNotifications();
                }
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
