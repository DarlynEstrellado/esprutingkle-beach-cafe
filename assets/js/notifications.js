/**
 * Esprutingkle Beach Cafe — Shared Notification Bell Controller (Admin & Customer)
 */
(() => {
    const esc = (s) => String(s ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');

    function timeAgo(dateStr) {
        if (!dateStr) return '';
        const d = new Date(String(dateStr).replace(' ', 'T'));
        if (Number.isNaN(d.getTime())) return String(dateStr);
        const diffSec = Math.max(0, Math.floor((Date.now() - d.getTime()) / 1000));
        if (diffSec < 60) return 'Just now';
        const mins = Math.floor(diffSec / 60);
        if (mins < 60) return `${mins}m ago`;
        const hrs = Math.floor(mins / 60);
        if (hrs < 24) return `${hrs}h ago`;
        const days = Math.floor(hrs / 24);
        if (days < 7) return `${days}d ago`;
        return d.toLocaleDateString('en-PH', { month: 'short', day: 'numeric' });
    }

    function iconForType(type) {
        if (type === 'booking') return '📅';
        if (type === 'cancel') return '⚠️';
        if (type === 'status') return '✓';
        return '🔔';
    }

    async function loadNotifications() {
        const badge = document.getElementById('notifBadge');
        const listEl = document.getElementById('notifList');
        const headerCount = document.getElementById('notifHeaderCount');
        const markAllBtn = document.getElementById('notifMarkAllBtn');
        if (!badge || !listEl) return;

        try {
            const res = await fetch('api/notifications.php?action=list', { cache: 'no-store' });
            const data = await res.json().catch(() => null);
            if (!res.ok || !data || !data.success) {
                listEl.innerHTML = `<div class="notif-empty">No notifications available right now.</div>`;
                return;
            }

            const unread = Number(data.unread_count || 0);
            const items = data.notifications || [];

            if (unread > 0) {
                badge.textContent = unread > 99 ? '99+' : String(unread);
                badge.style.display = 'inline-flex';
            } else {
                badge.style.display = 'none';
            }

            if (headerCount) {
                headerCount.textContent = unread > 0 ? `${unread} new` : 'All caught up';
            }
            if (markAllBtn) {
                markAllBtn.style.display = unread > 0 ? 'inline-block' : 'none';
            }

            if (items.length === 0) {
                listEl.innerHTML = `<div class="notif-empty">No notifications yet. You'll see reservation & status updates here.</div>`;
                return;
            }

            listEl.innerHTML = items.map(n => `
                <button type="button" class="notif-item ${n.is_read ? '' : 'unread'}" data-notif-id="${n.id}" data-notif-link="${esc(n.link_url || '')}">
                    <span class="notif-type-icon notif-type-${esc(n.type)}">${iconForType(n.type)}</span>
                    <span class="notif-body">
                        <span class="notif-title-row">
                            <strong>${esc(n.title)}</strong>
                            <small>${esc(timeAgo(n.created_at))}</small>
                        </span>
                        <span class="notif-msg">${esc(n.message)}</span>
                    </span>
                    ${n.is_read ? '' : '<span class="notif-unread-dot" aria-label="Unread"></span>'}
                </button>
            `).join('');

            listEl.querySelectorAll('.notif-item').forEach(itemBtn => {
                itemBtn.addEventListener('click', async () => {
                    const id = Number(itemBtn.dataset.notifId);
                    const link = itemBtn.dataset.notifLink;
                    if (itemBtn.classList.contains('unread')) {
                        await fetch('api/notifications.php?action=mark_read', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({ action: 'mark_read', id }),
                        }).catch(() => {});
                    }
                    document.getElementById('notifDropdown')?.classList.remove('open');
                    document.getElementById('notifBellBtn')?.setAttribute('aria-expanded', 'false');

                    if (link) {
                        const onAdmin = window.location.pathname.endsWith('admin.php');
                        if (onAdmin && link === 'admin.php') {
                            document.querySelector('[data-admin-tab="reservations"]')?.click();
                            loadNotifications();
                            return;
                        }
                        if (window.location.pathname.endsWith(link)) {
                            loadNotifications();
                            return;
                        }
                        window.location.href = link;
                    } else {
                        loadNotifications();
                    }
                });
            });
        } catch (err) {
            // Silently ignore transient network hiccups
        }
    }

    window.refreshNotifications = loadNotifications;

    document.addEventListener('DOMContentLoaded', () => {
        const bellBtn = document.getElementById('notifBellBtn');
        const dropdown = document.getElementById('notifDropdown');
        const markAllBtn = document.getElementById('notifMarkAllBtn');
        if (!bellBtn || !dropdown) return;

        bellBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            const isOpen = dropdown.classList.toggle('open');
            bellBtn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
            if (isOpen) {
                loadNotifications();
            }
        });

        dropdown.addEventListener('click', (e) => e.stopPropagation());

        document.addEventListener('click', () => {
            if (dropdown.classList.contains('open')) {
                dropdown.classList.remove('open');
                bellBtn.setAttribute('aria-expanded', 'false');
            }
        });

        markAllBtn?.addEventListener('click', async () => {
            await fetch('api/notifications.php?action=mark_all_read', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'mark_all_read' }),
            }).catch(() => {});
            loadNotifications();
        });

        loadNotifications();
        setInterval(loadNotifications, 15000);
        document.addEventListener('visibilitychange', () => {
            if (!document.hidden) loadNotifications();
        });
    });
})();
