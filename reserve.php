<?php
$pageTitle = 'Reserve Now';
$activeNav = 'reserve';
require __DIR__ . '/includes/header.php';
$timeSlots = get_time_slots();
?>

<main class="section" style="padding-top:112px;min-height:calc(100vh - 140px);">
    <div class="container">
        <div class="section-header">
            <div>
                <span class="section-tag">Online Reservation & Pre-Order</span>
                <h1 class="section-title">Reserve Your Beachfront Spot</h1>
                <p class="section-subtitle">
                    Select your beach space, date, and time slot, add any pre-order food & drinks, and see your exact estimated total to pay before confirming.
                </p>
            </div>
            <div style="display:flex;gap:10px;flex-wrap:wrap;">
                <a href="spaces.php" class="btn btn-outline">Compare Beach Spaces</a>
                <a href="menu.php" class="btn btn-outline">Full Menu Page</a>
            </div>
        </div>

        <div class="reservation-grid">
            <!-- Left: Reservation Form -->
            <div class="card-panel">
                <h2 style="margin:0 0 16px;font-family:var(--font-display);font-size:1.45rem;">1. Reservation Details</h2>

                <?php if (!$user): ?>
                    <div class="alert alert-info">
                        <strong>Verified Gmail Required:</strong> You can pick your space and add your pre-order food now, then
                        <a href="auth.php?redirect=reserve.php" style="text-decoration:underline;font-weight:800;color:var(--navy);">Sign In or Sign Up with your verified @gmail.com</a>
                        to confirm your booking.
                    </div>
                <?php else: ?>
                    <div class="alert alert-success">
                        Booking as <strong><?= htmlspecialchars($user['full_name']) ?></strong> (<?= htmlspecialchars($user['email']) ?> ✓ Verified Gmail)
                    </div>
                <?php endif; ?>

                <div id="reserveAlert"></div>

                <form id="reservationForm">
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="resDate">Reservation Date *</label>
                            <input type="date" id="resDate" class="form-control" min="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d', strtotime('+1 day')) ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="resTimeSlot">Time Slot *</label>
                            <select id="resTimeSlot" class="form-control" required>
                                <?php foreach ($timeSlots as $slot): ?>
                                    <option value="<?= htmlspecialchars($slot) ?>" <?= str_contains($slot, 'Sunset') ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($slot) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group full">
                            <label for="resZone">Selected Cafe Space / Zone *</label>
                            <select id="resZone" class="form-control" required></select>
                            <div class="avail-list" id="liveAvailabilityList"></div>
                        </div>

                        <div class="form-group">
                            <label for="resGuests">Number of Guests *</label>
                            <input type="number" id="resGuests" class="form-control" min="1" max="25" value="2" required>
                        </div>
                        <div class="form-group">
                            <label for="resPhone">Contact Mobile Number *</label>
                            <input type="tel" id="resPhone" class="form-control" placeholder="09XX XXX XXXX" value="<?= htmlspecialchars($user['phone'] ?? '') ?>" required>
                        </div>

                        <div class="form-group full">
                            <label for="resOccasion">Occasion / Visit Type</label>
                            <select id="resOccasion" class="form-control">
                                <option value="Casual Dining">Casual Dining / Coffee</option>
                                <option value="Sunset Hangout">Sunset Hangout</option>
                                <option value="Family Gathering">Family Gathering</option>
                                <option value="Birthday Celebration">Birthday Celebration</option>
                                <option value="Barkada Outing">Barkada Beach Outing</option>
                                <option value="Date Night">Romantic Beach Date</option>
                            </select>
                        </div>

                        <div class="form-group full">
                            <label for="resNotes">Special Requests (Optional)</label>
                            <textarea id="resNotes" rows="3" class="form-control" placeholder="High chair, sunset-facing table, birthday greeting, dietary notes..."></textarea>
                        </div>
                    </div>

                    <?php if ($user): ?>
                        <button type="submit" class="btn btn-primary btn-block" id="submitReserveBtn">
                            Confirm Reservation & Pre-Order
                        </button>
                    <?php else: ?>
                        <a href="auth.php?redirect=reserve.php" class="btn btn-primary btn-block">
                            Sign In with Verified Gmail to Complete Booking →
                        </a>
                    <?php endif; ?>
                </form>
            </div>

            <!-- Right: Inline Pre-Order Menu Picker + Exact Total Amount to Pay -->
            <div style="display:flex;flex-direction:column;gap:20px;">
                <div class="card-panel" id="preorderBagCard">
                    <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:8px;">
                        <h2 style="margin:0;font-family:var(--font-display);font-size:1.35rem;">2. Pre-Order Food & Drinks</h2>
                        <button type="button" class="btn btn-sm btn-outline" id="clearCartBtn">Clear</button>
                    </div>
                    <p style="font-size:0.83rem;color:var(--text-muted);margin:0 0 12px;">
                        Add dishes directly below or from the <a href="menu.php" style="color:var(--sunset);font-weight:700;text-decoration:underline;">Full Menu</a>. Everything you add is saved with your reservation.
                    </p>

                    <!-- Inline Quick Menu Picker -->
                    <div style="background:var(--ivory);border:1.5px solid var(--gold);border-radius:14px;padding:12px;margin-bottom:14px;">
                        <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-bottom:10px;">
                            <select id="resMenuCatFilter" class="form-control" style="padding:8px 10px;font-size:0.83rem;">
                                <option value="all">All 22 Categories</option>
                            </select>
                            <input type="search" id="resMenuSearch" class="form-control" style="padding:8px 10px;font-size:0.83rem;" placeholder="Search dish or drink...">
                        </div>
                        <div id="resMenuPickerList" style="display:flex;flex-direction:column;gap:8px;max-height:220px;overflow-y:auto;padding-right:2px;"></div>
                    </div>

                    <!-- Selected Pre-Order Items -->
                    <div style="font-size:0.82rem;font-weight:800;text-transform:uppercase;letter-spacing:0.05em;color:var(--navy);margin-bottom:6px;">
                        Your Selected Pre-Order Items (<span id="bagItemCountText">0</span>)
                    </div>
                    <div class="cart-items" id="cartItemsList"></div>

                    <!-- Exact Payment Summary & Total Amount to Pay -->
                    <div style="background:var(--navy);color:var(--ivory);border-radius:16px;padding:18px;margin-top:14px;border:2px solid var(--gold);">
                        <div style="font-size:0.75rem;font-weight:800;letter-spacing:0.08em;text-transform:uppercase;color:var(--gold);margin-bottom:10px;">
                            Reservation Payment Summary
                        </div>

                        <div style="display:flex;justify-content:space-between;font-size:0.88rem;margin-bottom:6px;color:var(--beige);">
                            <span>Pre-Order Food & Drinks Subtotal</span>
                            <strong id="cartTotalLabel">₱0.00</strong>
                        </div>

                        <div style="display:flex;justify-content:space-between;font-size:0.88rem;margin-bottom:6px;color:var(--beige);">
                            <span id="zoneFeeRowLabel">Space / Cottage Consumable Min.</span>
                            <strong id="zoneFeeAmountLabel">₱0.00</strong>
                        </div>

                        <div id="consumableCreditRow" style="display:none;justify-content:space-between;font-size:0.82rem;margin-bottom:8px;color:var(--aqua);">
                            <span>Consumable Credit Applied to Food</span>
                            <strong id="consumableCreditLabel">−₱0.00</strong>
                        </div>

                        <div style="border-top:1px solid rgba(216,193,138,0.45);margin-top:10px;padding-top:12px;display:flex;justify-content:space-between;align-items:baseline;">
                            <div>
                                <div style="font-weight:800;font-size:0.96rem;color:var(--ivory);">Total Amount to Pay</div>
                                <div style="font-size:0.74rem;color:var(--beige);">Payable at Esprutingkle Beach Cafe</div>
                            </div>
                            <span id="grandTotalToPayLabel" style="font-size:1.55rem;font-weight:800;color:var(--gold);">₱0.00</span>
                        </div>

                        <div id="zoneFeeSummary" style="margin-top:10px;font-size:0.78rem;color:var(--aqua);line-height:1.45;"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
