/**
 * Esprutingkle Beach Cafe — Customer Portal Interactions
 */

(() => {
    const peso = (v) => '₱' + Number(v || 0).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const escapeHtml = (s) => String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');

    function showToast(msg) {
        const t = document.getElementById('toast');
        t.textContent = msg;
        t.classList.add('show');
        clearTimeout(t._t);
        t._t = setTimeout(() => t.classList.remove('show'), 3000);
    }

    async function loadReservations() {
        const res = await fetch('api/reservations.php?action=my_reservations');
        const data = await res.json();
        if (!data.success) return;

        const list = data.reservations || [];
        document.getElementById('kpiTotal').textContent = list.length;
        document.getElementById('kpiConfirmed').textContent = list.filter(r => r.status === 'confirmed' || r.status === 'checked_in').length;
        document.getElementById('kpiPending').textContent = list.filter(r => r.status === 'pending').length;
        const preorderSum = list.filter(r => r.status !== 'cancelled').reduce((a, r) => a + Number(r.preorder_total || 0), 0);
        document.getElementById('kpiPreorder').textContent = peso(preorderSum);

        const container = document.getElementById('bookingsContainer');
        if (list.length === 0) {
            container.innerHTML = `
                <div class="card-panel" style="text-align:center;padding:42px;">
                    <h3 style="font-family:var(--font-display);margin:0 0 8px;">No Reservations Yet</h3>
                    <p style="color:var(--text-muted);margin:0 0 18px;">Walk through our beachfront zones and reserve your sunset loft or table today!</p>
                    <a href="reserve.php" class="btn btn-primary">Book Your First Visit →</a>
                </div>
            `;
            return;
        }

        container.innerHTML = list.map(r => {
            const canCancel = ['pending', 'confirmed'].includes(r.status);
            const totalDue = Number(r.total_amount_due ?? Math.max(Number(r.consumable_fee || 0), Number(r.preorder_total || 0)));
            const itemsHtml = r.items && r.items.length > 0
                ? `<div style="margin-top:12px;padding-top:12px;border-top:1px solid var(--border-soft);">
                        <strong style="font-size:0.84rem;color:var(--navy);">Pre-Ordered Food & Drinks (${peso(r.preorder_total)}):</strong>
                        <ul style="margin:6px 0 0 18px;padding:0;font-size:0.85rem;color:var(--text-muted);">
                            ${r.items.map(it => `<li>${it.quantity}× ${escapeHtml(it.item_name)} (${peso(it.unit_price)} ea) — <strong>${peso(it.subtotal)}</strong></li>`).join('')}
                        </ul>
                   </div>`
                : `<div style="margin-top:10px;font-size:0.82rem;color:var(--text-muted);">No pre-ordered dishes — ordering at the cafe.</div>`;

            const paymentBox = `
                <div style="margin-top:12px;padding:12px 14px;background:var(--navy);color:var(--ivory);border-radius:12px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;border:1.5px solid var(--gold);">
                    <div style="font-size:0.8rem;color:var(--beige);">
                        Pre-Order Food: <strong>${peso(r.preorder_total)}</strong> • Space Fee: <strong>${r.consumable_fee > 0 ? peso(r.consumable_fee) + ' consumable' : 'Free'}</strong>
                    </div>
                    <div style="font-size:0.95rem;font-weight:800;color:var(--gold);">
                        Est. Total to Pay: ${peso(totalDue)}
                    </div>
                </div>
            `;

            const notesHtml = r.admin_notes
                ? `<div class="alert alert-info" style="margin:12px 0 0;padding:9px 12px;font-size:0.84rem;"><strong>Esprutingkle Cafe Note:</strong> ${escapeHtml(r.admin_notes)}</div>`
                : '';

            return `
                <article class="card-panel booking-card-grid">
                    <img src="${escapeHtml(r.zone_image)}" alt="${escapeHtml(r.zone_name)}" class="booking-card-img">
                    <div>
                        <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:12px;flex-wrap:wrap;">
                            <div>
                                <span style="font-size:0.78rem;color:var(--sunset);font-weight:700;">REF: ${escapeHtml(r.reference_code)}</span>
                                <h3 style="margin:2px 0 4px;font-family:var(--font-display);font-size:1.35rem;">${escapeHtml(r.zone_name)}</h3>
                            </div>
                            <span class="status-badge status-${escapeHtml(r.status)}">${escapeHtml(r.status.replace('_', ' '))}</span>
                        </div>

                        <div style="display:flex;flex-wrap:wrap;gap:14px;margin-top:8px;font-size:0.88rem;color:var(--navy);">
                            <span>📅 <strong>${escapeHtml(r.reservation_date)}</strong></span>
                            <span>🕒 ${escapeHtml(r.time_slot)}</span>
                            <span>👥 ${r.guests_count} Guest${r.guests_count > 1 ? 's' : ''}</span>
                            <span>🎉 ${escapeHtml(r.occasion)}</span>
                            <span>📞 ${escapeHtml(r.contact_phone)}</span>
                        </div>

                        ${r.special_requests ? `<div style="margin-top:8px;font-size:0.84rem;color:var(--text-muted);"><strong>Your Request:</strong> ${escapeHtml(r.special_requests)}</div>` : ''}
                        ${itemsHtml}
                        ${paymentBox}
                        ${notesHtml}

                        ${canCancel ? `
                            <div style="margin-top:14px;display:flex;gap:10px;">
                                <button type="button" class="btn btn-danger btn-sm" data-cancel-id="${r.id}">Cancel Reservation</button>
                            </div>
                        ` : ''}
                    </div>
                </article>
            `;
        }).join('');

        container.querySelectorAll('[data-cancel-id]').forEach(btn => {
            btn.addEventListener('click', async () => {
                if (!confirm('Are you sure you want to cancel this reservation?')) return;
                const res = await fetch('api/reservations.php?action=cancel', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'cancel', id: Number(btn.dataset.cancelId), reason: 'Cancelled by customer' }),
                });
                const out = await res.json();
                showToast(out.message || out.error);
                if (out.success) {
                    loadReservations();
                    if (typeof window.refreshNotifications === 'function') {
                        window.refreshNotifications();
                    }
                }
            });
        });
    }

    document.querySelectorAll('.dash-tabs .pill-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('.dash-tabs .pill-btn').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            const tab = btn.dataset.tab;
            document.getElementById('tabBookings').style.display = tab === 'bookings' ? 'block' : 'none';
            document.getElementById('tabProfile').style.display = tab === 'profile' ? 'block' : 'none';
        });
    });

    document.getElementById('profileForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        const res = await fetch('api/auth.php?action=update_profile', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                action: 'update_profile',
                full_name: document.getElementById('profName').value.trim(),
                phone: document.getElementById('profPhone').value.trim(),
            }),
        });
        const data = await res.json();
        document.getElementById('profileAlert').innerHTML =
            `<div class="alert alert-${data.success ? 'success' : 'error'}">${escapeHtml(data.message || data.error)}</div>`;
    });

    document.getElementById('logoutBtn')?.addEventListener('click', async () => {
        await fetch('api/auth.php?action=logout', { method: 'POST' });
        window.location.href = 'index.php';
    });

    document.addEventListener('DOMContentLoaded', loadReservations);
})();
