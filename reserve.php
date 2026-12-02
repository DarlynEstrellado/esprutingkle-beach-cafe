<?php
$pageTitle = 'Reserve Now';
$activeNav = 'reserve';
require __DIR__ . '/includes/header.php';
$timeSlots = get_time_slots();
?>

<main class="reserve-page">
    <div class="container reserve-container">
        <!-- Slim Header Strip -->
        <div class="reserve-topbar">
            <div>
                <h1 class="reserve-heading">Reserve Your Beachfront Spot</h1>
            </div>
            <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                <?php if ($user): ?>
                    <span class="reserve-user-pill">✓ <?= htmlspecialchars($user['full_name']) ?> (<?= htmlspecialchars($user['email']) ?>)</span>
                <?php else: ?>
                    <a href="auth.php?redirect=reserve.php" class="btn btn-lagoon btn-sm">Sign In with Verified Gmail</a>
                <?php endif; ?>
                <a href="spaces.php" class="btn btn-outline btn-sm">Spaces</a>
                <a href="menu.php" class="btn btn-outline btn-sm">Full Menu</a>
            </div>
        </div>

        <div id="reserveAlert"></div>

        <div class="reserve-grid-compact">
            <!-- Left: Compact Reservation Details -->
            <div class="card-panel reserve-card">
                <div class="reserve-card-title">
                    <h2>1. Reservation Details</h2>
                    <span style="font-size:0.75rem;color:var(--text-muted);">Click any spot tile to select</span>
                </div>

                <form id="reservationForm">
                    <div class="reserve-row-2">
                        <div class="form-group">
                            <label for="resDate">Date *</label>
                            <input type="date" id="resDate" class="form-control form-control-sm" min="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d', strtotime('+1 day')) ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="resTimeSlot">Time Slot *</label>
                            <select id="resTimeSlot" class="form-control form-control-sm" required>
                                <?php foreach ($timeSlots as $slot): ?>
                                    <option value="<?= htmlspecialchars($slot) ?>" <?= str_contains($slot, 'Sunset') ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($slot) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="form-group" style="margin-bottom:8px;">
                        <label for="resZone">Selected Beach Space / Zone *</label>
                        <select id="resZone" class="form-control form-control-sm" required></select>
                        <div class="avail-grid-compact" id="liveAvailabilityList"></div>
                    </div>

                    <div class="reserve-row-3">
                        <div class="form-group">
                            <label for="resGuests">Guests *</label>
                            <input type="number" id="resGuests" class="form-control form-control-sm" min="1" max="25" value="2" required>
                        </div>
                        <div class="form-group">
                            <label for="resPhone">Mobile No. *</label>
                            <input type="tel" id="resPhone" class="form-control form-control-sm" placeholder="09XX XXX XXXX" value="<?= htmlspecialchars($user['phone'] ?? '') ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="resOccasion">Occasion</label>
                            <select id="resOccasion" class="form-control form-control-sm">
                                <option value="Casual Dining">Casual Dining</option>
                                <option value="Sunset Hangout">Sunset Hangout</option>
                                <option value="Family Gathering">Family Gathering</option>
                                <option value="Birthday Celebration">Birthday</option>
                                <option value="Barkada Outing">Barkada Outing</option>
                                <option value="Date Night">Date Night</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group" style="margin-bottom:0;">
                        <label for="resNotes">Special Requests (Optional)</label>
                        <input type="text" id="resNotes" class="form-control form-control-sm" placeholder="Sunset-facing table, high chair, birthday greeting, dietary notes...">
                    </div>
                </form>
            </div>

            <!-- Right: Compact Pre-Order Food & Live Payment Summary -->
            <div class="card-panel reserve-card" id="preorderBagCard">
                <div class="reserve-card-title">
                    <h2>2. Pre-Order Food & Total</h2>
                    <button type="button" class="btn btn-sm btn-outline" id="clearCartBtn" style="padding:4px 10px;font-size:0.75rem;">Clear Bag</button>
                </div>

                <!-- Compact Inline Menu Picker -->
                <div class="reserve-picker-box">
                    <div class="reserve-row-2" style="gap:8px;margin-bottom:8px;">
                        <select id="resMenuCatFilter" class="form-control form-control-sm">
                            <option value="all">All 22 Categories</option>
                        </select>
                        <input type="search" id="resMenuSearch" class="form-control form-control-sm" placeholder="Search dish or drink...">
                    </div>
                    <div id="resMenuPickerList" class="reserve-picker-list"></div>
                </div>

                <!-- Selected Items -->
                <div style="display:flex;justify-content:space-between;align-items:center;margin:8px 0 4px;">
                    <span style="font-size:0.76rem;font-weight:800;text-transform:uppercase;letter-spacing:0.05em;color:var(--navy);">
                        Selected Pre-Orders (<span id="bagItemCountText">0</span>)
                    </span>
                </div>
                <div class="cart-items reserve-cart-compact" id="cartItemsList"></div>

                <!-- Compact Payment Summary -->
                <div class="reserve-summary-box">
                    <div class="reserve-sum-row">
                        <span>Pre-Order Food Subtotal</span>
                        <strong id="cartTotalLabel">₱0.00</strong>
                    </div>
                    <div class="reserve-sum-row">
                        <span id="zoneFeeRowLabel">Space / Cottage Fee</span>
                        <strong id="zoneFeeAmountLabel">₱0.00</strong>
                    </div>
                    <div id="consumableCreditRow" class="reserve-sum-row" style="display:none;color:var(--aqua);">
                        <span>Consumable Credit Applied</span>
                        <strong id="consumableCreditLabel">−₱0.00</strong>
                    </div>
                    <div class="reserve-sum-total">
                        <div style="width:100%;">
                            <div style="font-weight:800;font-size:0.9rem;color:var(--ivory);">Total Amount to Pay</div>
                            <div id="zoneFeeSummary" style="font-size:0.72rem;color:var(--aqua);line-height:1.35;margin-top:2px;"></div>
                        </div>
                        <div class="reserve-total-action-row">
                            <span id="grandTotalToPayLabel" style="font-size:1.45rem;font-weight:800;color:var(--gold);white-space:nowrap;">₱0.00</span>
                            <?php if ($user): ?>
                                <button type="submit" form="reservationForm" class="btn btn-primary" id="submitReserveBtn">
                                    Confirm Reservation →
                                </button>
                            <?php else: ?>
                                <a href="auth.php?redirect=reserve.php" class="btn btn-primary">
                                    Sign In to Book →
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
