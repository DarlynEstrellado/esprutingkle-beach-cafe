/**
 * Esprutingkle Beach Cafe — Multi-Page Frontend Controller
 * - walkthrough.php (#wtStage)
 * - spaces.php (#zonesGrid)
 * - menu.php (#menuGrid)
 * - gallery.php (#customersGalleryGrid & #sceneryGalleryGrid)
 * - reserve.php (#reservationForm + #resMenuPickerList + Payment Summary)
 */

(() => {
    const state = {
        stops: [],
        activeStopIdx: 0,
        autoTimer: null,
        zones: [],
        categories: [],
        menuItems: [],
        activeGroup: 'all',
        activeCategory: 'all',
        searchQuery: '',
        resMenuCategory: 'all',
        resMenuSearch: '',
        sceneryGallery: [],
        customerAlbum: [],
        activeGalleryTab: 'all',
        cart: JSON.parse(localStorage.getItem('esp_preorder_cart') || '[]'),
    };

    const peso = (v) => '₱' + Number(v || 0).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

    function showToast(msg) {
        const t = document.getElementById('toast');
        if (!t) return;
        t.textContent = msg;
        t.classList.add('show');
        clearTimeout(t._timer);
        t._timer = setTimeout(() => t.classList.remove('show'), 3000);
    }

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function openLightbox(src, caption = '') {
        const modal = document.getElementById('lightboxModal');
        if (!modal) return;
        document.getElementById('lightboxImg').src = src;
        document.getElementById('lightboxCaption').textContent = caption;
        modal.classList.add('open');
    }

    function updateNavBagCount() {
        const badge = document.getElementById('navBagCount');
        const totalQty = state.cart.reduce((acc, c) => acc + Number(c.quantity || 0), 0);
        if (badge) badge.textContent = totalQty;
        const bagText = document.getElementById('bagItemCountText');
        if (bagText) bagText.textContent = totalQty;
    }

    // ---------- Virtual Walkthrough (walkthrough.php) & Gallery (gallery.php) ----------
    async function loadWalkthroughAndGallery() {
        const hasWalkthrough = !!document.getElementById('wtStage');
        const hasGallery = !!document.getElementById('customersGalleryGrid') || !!document.getElementById('sceneryGalleryGrid');
        if (!hasWalkthrough && !hasGallery) return;

        // Instant hydration from server-rendered stops so Walkthrough never gets stuck on "Loading tour..."
        if (hasWalkthrough && Array.isArray(window.ESP_WALKTHROUGH_STOPS) && window.ESP_WALKTHROUGH_STOPS.length > 0) {
            state.stops = window.ESP_WALKTHROUGH_STOPS;
            renderWalkthroughRail();
            renderStop(0);
        }

        try {
            const res = await fetch('api/walkthrough.php');
            if (!res.ok) return;
            const data = await res.json();
            if (!data.success) return;

            if (Array.isArray(data.stops) && data.stops.length > 0) {
                state.stops = data.stops;
                if (hasWalkthrough) {
                    renderWalkthroughRail();
                    renderStop(state.activeStopIdx < state.stops.length ? state.activeStopIdx : 0);
                }
            }
            state.sceneryGallery = data.scenery_gallery || [];
            state.customerAlbum = data.customer_album || [];

            if (hasGallery) {
                renderGallery();
            }
        } catch (err) {
            // Keep preloaded server-side stops active if API fetch fails transiently
        }
    }

    function renderWalkthroughRail() {
        const rail = document.getElementById('wtStepsRail');
        if (!rail) return;
        rail.innerHTML = state.stops.map((st, idx) => `
            <button type="button" class="wt-step-btn ${idx === state.activeStopIdx ? 'active' : ''}" data-idx="${idx}">
                <span class="wt-step-num">STOP 0${st.step_number}</span>
                <span class="wt-step-name">${escapeHtml(st.title)}</span>
            </button>
        `).join('');

        rail.querySelectorAll('.wt-step-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                stopAutoTour();
                renderStop(Number(btn.dataset.idx));
            });
        });
    }

    function renderStop(idx) {
        const stop = state.stops[idx];
        if (!stop) return;
        state.activeStopIdx = idx;

        const img = document.getElementById('wtMainImg');
        img.style.opacity = '0.35';
        setTimeout(() => {
            img.src = stop.image_path;
            img.alt = stop.title;
            img.style.opacity = '1';
        }, 120);

        document.getElementById('wtStepBadge').textContent = `STOP 0${stop.step_number} / 0${state.stops.length}`;
        document.getElementById('wtVibeBadge').textContent = stop.vibe_tag || 'Beach Cafe';
        document.getElementById('wtBestTime').textContent = `Best Time: ${stop.best_time || 'All Day'}`;
        document.getElementById('wtTitle').textContent = stop.title;
        document.getElementById('wtSubtitle').textContent = stop.subtitle || '';
        document.getElementById('wtStory').textContent = stop.story || '';

        const secImg = document.getElementById('wtSecondaryImg');
        if (stop.secondary_image) {
            secImg.src = stop.secondary_image;
            secImg.style.display = 'block';
            secImg.onclick = () => openLightbox(stop.secondary_image, stop.title);
        } else {
            secImg.style.display = 'none';
        }

        document.getElementById('wtZoneName').textContent = stop.zone_name || 'Esprutingkle Beach Area';
        const feeText = stop.consumable_fee > 0 ? `${peso(stop.consumable_fee)} consumable` : 'No minimum fee';
        document.getElementById('wtZoneMeta').textContent =
            stop.capacity_max ? `Seats ${stop.capacity_min}–${stop.capacity_max} guests • ${feeText}` : feeText;

        const reserveBtn = document.getElementById('wtReserveSpotBtn');
        reserveBtn.onclick = () => {
            const url = stop.zone_id ? `reserve.php?zone=${stop.zone_id}` : 'reserve.php';
            window.location.href = url;
        };

        const layer = document.getElementById('wtHotspotsLayer');
        layer.innerHTML = (stop.hotspots || []).map((hs, i) => `
            <div class="wt-hotspot" style="left:${hs.x}%;top:${hs.y}%;" data-hs="${i}">
                <div class="wt-hotspot-dot">${i + 1}</div>
                <div class="wt-hotspot-tip">
                    <strong>${escapeHtml(hs.label)}</strong>
                    <span>${escapeHtml(hs.note)}</span>
                </div>
            </div>
        `).join('');

        layer.querySelectorAll('.wt-hotspot').forEach(el => {
            el.addEventListener('click', (e) => {
                e.stopPropagation();
                const isActive = el.classList.contains('active');
                layer.querySelectorAll('.wt-hotspot').forEach(x => x.classList.remove('active'));
                if (!isActive) el.classList.add('active');
            });
        });

        document.querySelectorAll('.wt-step-btn').forEach((b, i) => {
            b.classList.toggle('active', i === idx);
        });
    }

    function stopAutoTour() {
        if (state.autoTimer) {
            clearInterval(state.autoTimer);
            state.autoTimer = null;
            const btn = document.getElementById('wtAutoBtn');
            if (btn) btn.textContent = '▶ Auto Tour';
        }
    }

    function toggleAutoTour() {
        if (!state.stops.length) return;
        if (state.autoTimer) {
            stopAutoTour();
            return;
        }
        const btn = document.getElementById('wtAutoBtn');
        if (btn) btn.textContent = '⏸ Pause Tour';
        state.autoTimer = setInterval(() => {
            const next = (state.activeStopIdx + 1) % state.stops.length;
            renderStop(next);
        }, 5000);
    }

    // ---------- Zones (spaces.php & reserve.php) ----------
    async function loadZones() {
        const hasSpacesGrid = !!document.getElementById('zonesGrid');
        const hasResZone = !!document.getElementById('resZone');
        if (!hasSpacesGrid && !hasResZone) return;

        const res = await fetch('api/reservations.php?action=zones');
        const data = await res.json();
        if (!data.success) return;

        state.zones = data.zones || [];

        if (hasSpacesGrid) renderZonesGrid();
        if (hasResZone) {
            populateZoneSelect();
            const params = new URLSearchParams(window.location.search);
            const preZone = Number(params.get('zone') || 0);
            if (preZone > 0 && state.zones.some(z => z.id === preZone)) {
                selectZoneForBooking(preZone, false);
            }
            checkLiveAvailability();
            updatePaymentSummary();
        }
    }

    function renderZonesGrid() {
        const grid = document.getElementById('zonesGrid');
        if (!grid) return;
        grid.innerHTML = state.zones.map(z => {
            const amenities = (z.amenities || '').split(',').map(s => s.trim()).filter(Boolean);
            const feeBadge = z.consumable_fee > 0 ? `${peso(z.consumable_fee)} Consumable` : 'Free Table Reservation';
            return `
                <article class="zone-card">
                    <div class="zone-card-img">
                        <img src="${escapeHtml(z.image_path)}" alt="${escapeHtml(z.name)}" loading="lazy">
                        <span class="zone-fee-badge">${feeBadge}</span>
                    </div>
                    <div class="zone-card-body">
                        <h3>${escapeHtml(z.name)}</h3>
                        <div style="font-size:0.82rem;color:var(--sunset);font-weight:600;">
                            👥 ${z.capacity_min}–${z.capacity_max} Guests • ${z.total_units} Spots Available
                        </div>
                        <p>${escapeHtml(z.description)}</p>
                        <div class="chip-row">
                            ${amenities.slice(0, 4).map(a => `<span class="chip">${escapeHtml(a)}</span>`).join('')}
                        </div>
                        <a href="reserve.php?zone=${z.id}" class="btn btn-primary btn-block" style="margin-top:8px;">
                            Select & Reserve →
                        </a>
                    </div>
                </article>
            `;
        }).join('');
    }

    function populateZoneSelect() {
        const sel = document.getElementById('resZone');
        if (!sel) return;
        sel.innerHTML = state.zones.map(z => {
            const fee = z.consumable_fee > 0 ? ` — ${peso(z.consumable_fee)} consumable` : ' — Free';
            return `<option value="${z.id}">${escapeHtml(z.name)} (${z.capacity_min}–${z.capacity_max} pax${fee})</option>`;
        }).join('');
        updatePaymentSummary();
    }

    function selectZoneForBooking(zoneId, notify = true) {
        const sel = document.getElementById('resZone');
        if (!sel) return;
        sel.value = String(zoneId);
        const z = state.zones.find(x => x.id === zoneId);
        if (z) {
            const guestsInput = document.getElementById('resGuests');
            if (guestsInput) {
                if (Number(guestsInput.value) < z.capacity_min) guestsInput.value = z.capacity_min;
                if (Number(guestsInput.value) > z.capacity_max) guestsInput.value = z.capacity_max;
            }
            if (notify) showToast(`Selected "${z.name}"`);
        }
        updatePaymentSummary();
        highlightAvailabilitySelection();
    }

    function getSelectedZone() {
        const sel = document.getElementById('resZone');
        if (!sel) return null;
        return state.zones.find(x => x.id === Number(sel.value)) || null;
    }

    /**
     * Computes & displays exact Pre-Order Subtotal, Zone Consumable Fee, and Total Amount to Pay.
     */
    function updatePaymentSummary() {
        const subtotalEl = document.getElementById('cartTotalLabel');
        const zoneFeeEl = document.getElementById('zoneFeeAmountLabel');
        const zoneRowLabel = document.getElementById('zoneFeeRowLabel');
        const creditRow = document.getElementById('consumableCreditRow');
        const creditEl = document.getElementById('consumableCreditLabel');
        const grandEl = document.getElementById('grandTotalToPayLabel');
        const summaryEl = document.getElementById('zoneFeeSummary');
        const submitBtn = document.getElementById('submitReserveBtn');

        const preorderSubtotal = state.cart.reduce((acc, c) => acc + (Number(c.price) * Number(c.quantity)), 0);
        const z = getSelectedZone();
        const consumableFee = z ? Number(z.consumable_fee || 0) : 0;

        // Consumable fee covers food & drinks up to consumableFee; customer pays whichever is higher
        const consumableApplied = Math.min(preorderSubtotal, consumableFee);
        const totalToPay = Math.max(consumableFee, preorderSubtotal);

        if (subtotalEl) subtotalEl.textContent = peso(preorderSubtotal);
        if (zoneRowLabel) zoneRowLabel.textContent = z ? `${z.name} Fee` : 'Space / Cottage Fee';
        if (zoneFeeEl) zoneFeeEl.textContent = consumableFee > 0 ? peso(consumableFee) : '₱0.00 (Free)';

        if (creditRow && creditEl) {
            if (consumableFee > 0 && preorderSubtotal > 0) {
                creditRow.style.display = 'flex';
                creditEl.textContent = '−' + peso(consumableApplied);
            } else {
                creditRow.style.display = 'none';
            }
        }

        if (grandEl) grandEl.textContent = peso(totalToPay);

        if (summaryEl && z) {
            if (consumableFee > 0) {
                if (preorderSubtotal === 0) {
                    summaryEl.textContent = `Includes ${peso(consumableFee)} consumable minimum for ${z.name}, which you can use on food & drinks at the cafe or pre-order above.`;
                } else if (preorderSubtotal < consumableFee) {
                    const remaining = consumableFee - preorderSubtotal;
                    summaryEl.textContent = `Your ${peso(preorderSubtotal)} pre-order is covered by the ${peso(consumableFee)} consumable minimum (plus ${peso(remaining)} remaining credit to order at the cafe).`;
                } else {
                    summaryEl.textContent = `Your ${peso(preorderSubtotal)} pre-order meets the ${peso(consumableFee)} consumable minimum — no extra cottage fee!`;
                }
            } else {
                summaryEl.textContent = preorderSubtotal > 0
                    ? `${z.name} has no table fee. Your total reflects your selected pre-order food & drinks.`
                    : `${z.name} has no reservation fee. Add pre-order dishes above to see your exact food total, or order when you arrive!`;
            }
        }

        if (submitBtn && !submitBtn.disabled) {
            submitBtn.textContent = 'Confirm Reservation →';
        }
    }

    async function checkLiveAvailability() {
        const dateEl = document.getElementById('resDate');
        const slotEl = document.getElementById('resTimeSlot');
        const list = document.getElementById('liveAvailabilityList');
        if (!dateEl || !slotEl || !list) return;

        const date = dateEl.value;
        const slot = slotEl.value;
        if (!date || !slot) return;

        const res = await fetch(`api/reservations.php?action=availability&date=${encodeURIComponent(date)}&time_slot=${encodeURIComponent(slot)}`);
        const data = await res.json();
        if (!data.success) return;

        const selectedId = Number(document.getElementById('resZone').value);
        list.innerHTML = (data.zones || []).map(z => `
            <div class="avail-row ${z.id === selectedId ? 'selected' : ''}" data-avail-zone="${z.id}">
                <div>
                    <strong>${escapeHtml(z.name)}</strong>
                    <div style="font-size:0.75rem;color:var(--text-muted);">${z.capacity_min}–${z.capacity_max} guests • ${z.consumable_fee > 0 ? peso(z.consumable_fee) + ' consumable' : 'Free table'}</div>
                </div>
                <span class="avail-badge ${z.available ? 'avail-ok' : 'avail-full'}">
                    ${z.available ? `${z.remaining_units} / ${z.total_units} left` : 'Fully Booked'}
                </span>
            </div>
        `).join('');

        list.querySelectorAll('[data-avail-zone]').forEach(row => {
            row.addEventListener('click', () => selectZoneForBooking(Number(row.dataset.availZone)));
        });
    }

    function highlightAvailabilitySelection() {
        const sel = document.getElementById('resZone');
        if (!sel) return;
        const selectedId = Number(sel.value);
        document.querySelectorAll('[data-avail-zone]').forEach(row => {
            row.classList.toggle('selected', Number(row.dataset.availZone) === selectedId);
        });
    }

    // ---------- Menu (menu.php) & Inline Picker (reserve.php) ----------
    async function loadMenu() {
        const hasMenuGrid = !!document.getElementById('menuGrid');
        const hasReservePicker = !!document.getElementById('resMenuPickerList');
        if (!hasMenuGrid && !hasReservePicker) return;

        const res = await fetch('api/menu.php?action=list');
        const data = await res.json();
        if (!data.success) return;

        state.categories = data.categories || [];
        state.menuItems = data.items || [];

        if (hasMenuGrid) {
            renderCategoryStrip();
            renderMenuItems();
        }
        if (hasReservePicker) {
            populateReserveMenuCategories();
            renderReserveMenuPicker();
        }
    }

    function populateReserveMenuCategories() {
        const sel = document.getElementById('resMenuCatFilter');
        if (!sel) return;
        sel.innerHTML = `<option value="all">All ${state.categories.length} Categories</option>` +
            state.categories.map(c => `<option value="${escapeHtml(c.slug)}">${escapeHtml(c.name)}</option>`).join('');
    }

    function renderReserveMenuPicker() {
        const list = document.getElementById('resMenuPickerList');
        if (!list) return;

        const q = state.resMenuSearch.trim().toLowerCase();
        const filtered = state.menuItems.filter(it => {
            if (state.resMenuCategory !== 'all' && it.category_slug !== state.resMenuCategory) return false;
            if (q && !(it.name.toLowerCase().includes(q) || it.category_name.toLowerCase().includes(q))) return false;
            return true;
        });

        if (filtered.length === 0) {
            list.innerHTML = `<div style="text-align:center;color:var(--text-muted);font-size:0.82rem;padding:12px;">No matching food or drink found.</div>`;
            return;
        }

        list.innerHTML = filtered.slice(0, 40).map(it => {
            const inCart = state.cart.find(c => c.id === it.id);
            return `
                <div class="picker-dish-row" style="display:flex;align-items:center;justify-content:space-between;gap:8px;padding:8px 10px;background:var(--beige);border-radius:10px;font-size:0.82rem;width:100%;max-width:100%;min-width:0;flex-shrink:0;">
                    <div style="display:flex;align-items:center;gap:8px;min-width:0;flex:1 1 auto;overflow:hidden;">
                        <img src="${escapeHtml(it.image_path)}" alt="" style="width:40px;height:40px;object-fit:cover;border-radius:8px;flex-shrink:0;">
                        <div style="min-width:0;flex:1 1 auto;overflow:hidden;">
                            <div style="font-weight:700;color:var(--navy);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;line-height:1.25;">${escapeHtml(it.name)}</div>
                            <div style="font-size:0.74rem;color:var(--text-muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;line-height:1.25;margin-top:2px;">${escapeHtml(it.category_name)} • <strong style="color:var(--navy);">${peso(it.price)}</strong></div>
                        </div>
                    </div>
                    <button type="button" class="btn btn-sm ${inCart ? 'btn-lagoon' : 'btn-primary'}" style="padding:6px 11px;font-size:0.75rem;flex-shrink:0;white-space:nowrap;" data-res-add="${it.id}">
                        ${inCart ? `Added (${inCart.quantity}) +` : '+ Add'}
                    </button>
                </div>
            `;
        }).join('');

        list.querySelectorAll('[data-res-add]').forEach(btn => {
            btn.addEventListener('click', () => addToCart(Number(btn.dataset.resAdd)));
        });
    }

    function renderCategoryStrip() {
        const strip = document.getElementById('categoryStrip');
        if (!strip) return;
        const visibleCats = state.activeGroup === 'all' || state.activeGroup === 'bestsellers'
            ? state.categories
            : state.categories.filter(c => c.group_type === state.activeGroup);

        strip.innerHTML = `
            <button type="button" class="cat-card ${state.activeCategory === 'all' ? 'active' : ''}" data-cat="all">
                <img src="assets/images/ESPRUTINGKLE_MENU/SHORT_ORDERS.webp" alt="All Categories">
                <div class="cat-card-title">All Categories (${visibleCats.length})</div>
            </button>
            ${visibleCats.map(c => `
                <button type="button" class="cat-card ${state.activeCategory === c.slug ? 'active' : ''}" data-cat="${escapeHtml(c.slug)}">
                    <img src="${escapeHtml(c.image_path)}" alt="${escapeHtml(c.name)}" loading="lazy">
                    <div class="cat-card-title">${escapeHtml(c.name)}</div>
                </button>
            `).join('')}
        `;

        strip.querySelectorAll('.cat-card').forEach(btn => {
            btn.addEventListener('click', () => {
                state.activeCategory = btn.dataset.cat;
                renderCategoryStrip();
                renderMenuItems();
            });
        });
    }

    function renderMenuItems() {
        const grid = document.getElementById('menuGrid');
        if (!grid) return;

        const q = state.searchQuery.trim().toLowerCase();
        const filtered = state.menuItems.filter(it => {
            if (state.activeGroup === 'bestsellers' && !it.is_bestseller) return false;
            if (['food', 'drinks', 'desserts'].includes(state.activeGroup) && it.group_type !== state.activeGroup) return false;
            if (state.activeCategory !== 'all' && it.category_slug !== state.activeCategory) return false;
            if (q && !(it.name.toLowerCase().includes(q) || (it.description || '').toLowerCase().includes(q) || it.category_name.toLowerCase().includes(q))) {
                return false;
            }
            return true;
        });

        const countLabel = document.getElementById('menuCountLabel');
        if (countLabel) countLabel.textContent = `Showing ${filtered.length} menu item${filtered.length === 1 ? '' : 's'}`;

        if (filtered.length === 0) {
            grid.innerHTML = `<div class="card-panel" style="grid-column:1/-1;text-align:center;color:var(--text-muted);">No matching dishes found. Try another search or category!</div>`;
            return;
        }

        grid.innerHTML = filtered.map(it => {
            const inCart = state.cart.find(c => c.id === it.id);
            return `
                <article class="menu-item-card">
                    <div class="menu-item-img" data-preview-img="${escapeHtml(it.image_path)}" data-preview-cap="${escapeHtml(it.category_name + ' — ' + it.name)}">
                        <img src="${escapeHtml(it.image_path)}" alt="${escapeHtml(it.name)}" loading="lazy">
                        ${it.is_bestseller ? '<span class="bestseller-tag">★ Bestseller</span>' : ''}
                        <span class="cat-tag">${escapeHtml(it.category_name)}</span>
                    </div>
                    <div class="menu-item-body">
                        <div class="menu-item-top">
                            <h4>${escapeHtml(it.name)}</h4>
                            <span class="price-tag">${peso(it.price)}</span>
                        </div>
                        <p class="menu-item-desc">${escapeHtml(it.description || '')}</p>
                        <div class="menu-item-footer">
                            <span class="serving-meta">${escapeHtml(it.serving_size || 'Solo')}</span>
                            <button type="button" class="btn btn-sm ${inCart ? 'btn-lagoon' : 'btn-outline'}" data-add-item="${it.id}">
                                ${inCart ? `In Bag (${inCart.quantity}) +` : '+ Pre-order'}
                            </button>
                        </div>
                    </div>
                </article>
            `;
        }).join('');

        grid.querySelectorAll('[data-add-item]').forEach(btn => {
            btn.addEventListener('click', () => addToCart(Number(btn.dataset.addItem)));
        });
        grid.querySelectorAll('[data-preview-img]').forEach(el => {
            el.addEventListener('click', () => openLightbox(el.dataset.previewImg, el.dataset.previewCap));
        });
    }

    function saveCart() {
        localStorage.setItem('esp_preorder_cart', JSON.stringify(state.cart));
        updateNavBagCount();
        renderCart();
        renderMenuItems();
        renderReserveMenuPicker();
        updatePaymentSummary();
    }

    function addToCart(itemId) {
        const item = state.menuItems.find(x => x.id === itemId);
        if (!item) return;
        const existing = state.cart.find(c => c.id === itemId);
        if (existing) {
            existing.quantity += 1;
        } else {
            state.cart.push({ id: item.id, name: item.name, price: item.price, quantity: 1 });
        }
        saveCart();
        showToast(`Added "${item.name}" (${peso(item.price)}) to Pre-order`);
    }

    function updateCartQty(itemId, delta) {
        const idx = state.cart.findIndex(c => c.id === itemId);
        if (idx === -1) return;
        state.cart[idx].quantity += delta;
        if (state.cart[idx].quantity <= 0) {
            state.cart.splice(idx, 1);
        }
        saveCart();
    }

    function renderCart() {
        updateNavBagCount();
        const list = document.getElementById('cartItemsList');
        if (!list) return;

        if (state.cart.length === 0) {
            list.innerHTML = `<div style="padding:14px;text-align:center;color:var(--text-muted);font-size:0.84rem;border:1px dashed var(--border-soft);border-radius:12px;">No pre-order items selected yet. Use the menu picker above to add food & drinks!</div>`;
            updatePaymentSummary();
            return;
        }

        list.innerHTML = state.cart.map(c => `
            <div class="cart-row">
                <div>
                    <strong>${escapeHtml(c.name)}</strong>
                    <div style="font-size:0.76rem;color:var(--text-muted);">${peso(c.price)} × ${c.quantity} = <strong style="color:var(--navy);">${peso(c.price * c.quantity)}</strong></div>
                </div>
                <div class="qty-ctrl">
                    <button type="button" class="qty-btn" data-qty-dec="${c.id}">−</button>
                    <span>${c.quantity}</span>
                    <button type="button" class="qty-btn" data-qty-inc="${c.id}">+</button>
                </div>
            </div>
        `).join('');

        list.querySelectorAll('[data-qty-dec]').forEach(b => b.addEventListener('click', () => updateCartQty(Number(b.dataset.qtyDec), -1)));
        list.querySelectorAll('[data-qty-inc]').forEach(b => b.addEventListener('click', () => updateCartQty(Number(b.dataset.qtyInc), 1)));
        updatePaymentSummary();
    }

    // ---------- Gallery (gallery.php: CUSTOMERS_ALBUM + SCENERY) ----------
    function renderGallery() {
        const custSec = document.getElementById('customersGallerySection');
        const scenSec = document.getElementById('sceneryGallerySection');
        const custGrid = document.getElementById('customersGalleryGrid');
        const scenGrid = document.getElementById('sceneryGalleryGrid');
        if (!custGrid || !scenGrid) return;

        const custCount = state.customerAlbum.length;
        const scenCount = state.sceneryGallery.length;

        const allBtn = document.getElementById('galAllBtn');
        const custBtn = document.getElementById('galCustomersBtn');
        const scenBtn = document.getElementById('galSceneryBtn');
        if (allBtn) allBtn.textContent = `All Photos (${custCount + scenCount})`;
        if (custBtn) custBtn.textContent = `Customers Album (${custCount})`;
        if (scenBtn) scenBtn.textContent = `Beachfront Scenery (${scenCount})`;

        const custTag = document.getElementById('customersCountTag');
        const scenTag = document.getElementById('sceneryCountTag');
        if (custTag) custTag.textContent = `${custCount} customer photos`;
        if (scenTag) scenTag.textContent = `${scenCount} beachfront photos`;

        custSec.style.display = (state.activeGalleryTab === 'all' || state.activeGalleryTab === 'customers') ? 'block' : 'none';
        scenSec.style.display = (state.activeGalleryTab === 'all' || state.activeGalleryTab === 'scenery') ? 'block' : 'none';

        const buildItems = (photos, label) => photos.map((p, i) => `
            <div class="gallery-item" data-gal-src="${escapeHtml(p.path)}" data-gal-cap="${escapeHtml(label + ' — ' + p.filename)}">
                <img src="${escapeHtml(p.path)}" alt="${escapeHtml(label + ' #' + (i + 1))}" loading="lazy">
            </div>
        `).join('');

        custGrid.innerHTML = buildItems(state.customerAlbum, 'Customers Album');
        scenGrid.innerHTML = buildItems(state.sceneryGallery, 'Esprutingkle Scenery');

        document.querySelectorAll('.gallery-item').forEach(el => {
            el.addEventListener('click', () => openLightbox(el.dataset.galSrc, el.dataset.galCap));
        });
    }

    // ---------- Reservation Submission (reserve.php) ----------
    async function handleReservationSubmit(e) {
        e.preventDefault();
        if (!window.ESP_USER) {
            window.location.href = 'auth.php?redirect=reserve.php';
            return;
        }

        const btn = document.getElementById('submitReserveBtn');
        const alertBox = document.getElementById('reserveAlert');
        alertBox.innerHTML = '';
        btn.disabled = true;
        btn.textContent = 'Submitting Reservation...';

        try {
            const payload = {
                action: 'create',
                zone_id: Number(document.getElementById('resZone').value),
                reservation_date: document.getElementById('resDate').value,
                time_slot: document.getElementById('resTimeSlot').value,
                guests_count: Number(document.getElementById('resGuests').value),
                contact_phone: document.getElementById('resPhone').value.trim(),
                occasion: document.getElementById('resOccasion').value,
                special_requests: document.getElementById('resNotes').value.trim(),
                items: state.cart.map(c => ({ menu_item_id: c.id, quantity: c.quantity })),
            };

            const res = await fetch('api/reservations.php?action=create', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload),
            });
            const data = await res.json();

            if (!data.success) {
                alertBox.innerHTML = `<div class="alert alert-error">${escapeHtml(data.error || 'Could not complete reservation.')}</div>`;
                alertBox.scrollIntoView({ behavior: 'smooth', block: 'center' });
            } else {
                state.cart = [];
                saveCart();
                document.getElementById('resNotes').value = '';
                alertBox.innerHTML = `
                    <div class="alert alert-success">
                        <strong>Reservation Confirmed Request Submitted!</strong><br>
                        Reference Code: <code>${escapeHtml(data.reference_code)}</code><br>
                        Pre-Order Food Total: <strong>${peso(data.preorder_total)}</strong> • Space Fee: <strong>${peso(data.consumable_fee)}</strong><br>
                        <strong style="font-size:1.05rem;">Estimated Total Amount to Pay: ${peso(data.total_amount_due)}</strong><br>
                        <a href="customer.php" style="text-decoration:underline;font-weight:800;color:var(--navy);display:inline-block;margin-top:6px;">View Full Receipt in My Bookings →</a>
                    </div>
                `;
                alertBox.scrollIntoView({ behavior: 'smooth', block: 'center' });
                showToast(`Booked! Ref: ${data.reference_code} • Est. Total ${peso(data.total_amount_due)}`);
                checkLiveAvailability();
                if (typeof window.refreshNotifications === 'function') {
                    window.refreshNotifications();
                }
            }
        } catch (err) {
            alertBox.innerHTML = `<div class="alert alert-error">Network error. Please check your local PHP/MySQL server.</div>`;
        } finally {
            btn.disabled = false;
            updatePaymentSummary();
        }
    }

    // ---------- Event Wiring ----------
    document.addEventListener('DOMContentLoaded', () => {
        updateNavBagCount();
        loadWalkthroughAndGallery();
        loadZones();
        loadMenu();
        renderCart();

        document.getElementById('wtPrevBtn')?.addEventListener('click', () => {
            if (!state.stops.length) return;
            stopAutoTour();
            renderStop((state.activeStopIdx - 1 + state.stops.length) % state.stops.length);
        });
        document.getElementById('wtNextBtn')?.addEventListener('click', () => {
            if (!state.stops.length) return;
            stopAutoTour();
            renderStop((state.activeStopIdx + 1) % state.stops.length);
        });
        document.getElementById('wtAutoBtn')?.addEventListener('click', toggleAutoTour);
        document.getElementById('wtZoomBtn')?.addEventListener('click', () => {
            const st = state.stops[state.activeStopIdx];
            if (st) openLightbox(st.image_path, `${st.title} — ${st.subtitle || ''}`);
        });

        document.querySelectorAll('#menuGroupPills .pill-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                document.querySelectorAll('#menuGroupPills .pill-btn').forEach(b => b.classList.remove('active'));
                btn.classList.add('active');
                state.activeGroup = btn.dataset.group;
                state.activeCategory = 'all';
                renderCategoryStrip();
                renderMenuItems();
            });
        });

        document.getElementById('menuSearchInput')?.addEventListener('input', (e) => {
            state.searchQuery = e.target.value;
            renderMenuItems();
        });

        // Inline Reservation Menu Picker controls
        document.getElementById('resMenuCatFilter')?.addEventListener('change', (e) => {
            state.resMenuCategory = e.target.value;
            renderReserveMenuPicker();
        });
        document.getElementById('resMenuSearch')?.addEventListener('input', (e) => {
            state.resMenuSearch = e.target.value;
            renderReserveMenuPicker();
        });

        // Gallery filter pills
        const setGalTab = (tab, activeId) => {
            state.activeGalleryTab = tab;
            ['galAllBtn', 'galCustomersBtn', 'galSceneryBtn'].forEach(id => {
                document.getElementById(id)?.classList.toggle('active', id === activeId);
            });
            renderGallery();
        };
        document.getElementById('galAllBtn')?.addEventListener('click', () => setGalTab('all', 'galAllBtn'));
        document.getElementById('galCustomersBtn')?.addEventListener('click', () => setGalTab('customers', 'galCustomersBtn'));
        document.getElementById('galSceneryBtn')?.addEventListener('click', () => setGalTab('scenery', 'galSceneryBtn'));

        document.getElementById('resDate')?.addEventListener('change', checkLiveAvailability);
        document.getElementById('resTimeSlot')?.addEventListener('change', checkLiveAvailability);
        document.getElementById('resZone')?.addEventListener('change', () => {
            updatePaymentSummary();
            highlightAvailabilitySelection();
        });
        document.getElementById('clearCartBtn')?.addEventListener('click', () => {
            state.cart = [];
            saveCart();
            showToast('Pre-order bag cleared');
        });
        document.getElementById('reservationForm')?.addEventListener('submit', handleReservationSubmit);

        const lb = document.getElementById('lightboxModal');
        document.getElementById('lightboxClose')?.addEventListener('click', () => lb?.classList.remove('open'));
        lb?.addEventListener('click', (e) => {
            if (e.target === lb) lb.classList.remove('open');
        });
    });
})();
