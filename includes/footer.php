    <footer class="footer site-footer">
        <div class="container">
            <div class="footer-grid">
                <!-- Col 1: Brand & Tagline -->
                <div class="footer-brand-col">
                    <a href="index.php" class="footer-brand">
                        <div class="brand-mark">E</div>
                        <div>
                            <div class="brand-title">Esprutingkle Beach Cafe</div>
                            <div class="brand-sub">Villavert - Jimenez • Hamtic, Antique</div>
                        </div>
                    </a>
                    <p class="footer-tagline">
                        Sunset coffee, freshly grilled Filipino feasts, and elevated bamboo nipa lofts along the tranquil coastline of Hamtic, Antique.
                    </p>
                    <div class="footer-cta-row">
                        <a href="reserve.php" class="btn btn-primary btn-sm">Reserve a Spot</a>
                        <a href="<?= htmlspecialchars(APP_FACEBOOK) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline btn-sm footer-fb-btn">Facebook Page ↗</a>
                    </div>
                </div>

                <!-- Col 2: Explore -->
                <div class="footer-col">
                    <h4 class="footer-heading">Explore</h4>
                    <ul class="footer-links">
                        <li><a href="index.php">Home</a></li>
                        <li><a href="walkthrough.php">Virtual Walkthrough</a></li>
                        <li><a href="spaces.php">Beach Spaces & Lofts</a></li>
                        <li><a href="menu.php">Full Cafe Menu (22 Boards)</a></li>
                        <li><a href="gallery.php">Customers & Scenery Gallery</a></li>
                    </ul>
                </div>

                <!-- Col 3: Guest Services -->
                <div class="footer-col">
                    <h4 class="footer-heading">Reservations</h4>
                    <ul class="footer-links">
                        <li><a href="reserve.php">Reserve Now & Pre-Order</a></li>
                        <li><a href="auth.php?tab=login">Verified Gmail Sign In</a></li>
                        <li><a href="auth.php?tab=register">Create Customer Account</a></li>
                        <li><a href="customer.php">My Bookings</a></li>
                        <li><a href="contact.php">Directions & Map</a></li>
                    </ul>
                </div>

                <!-- Col 4: Contact & Hours Card -->
                <div class="footer-col footer-contact-col">
                    <h4 class="footer-heading">Visit & Contact</h4>
                    <div class="footer-contact-card">
                        <div class="footer-contact-row">
                            <span class="footer-label">Location</span>
                            <span><?= htmlspecialchars(APP_LOCATION) ?></span>
                        </div>
                        <div class="footer-contact-row">
                            <span class="footer-label">Open Hours</span>
                            <span><?= htmlspecialchars(APP_HOURS) ?></span>
                        </div>
                        <div class="footer-contact-row">
                            <span class="footer-label">Hotline</span>
                            <a href="tel:<?= htmlspecialchars(APP_PHONE) ?>"><?= htmlspecialchars(APP_PHONE) ?></a>
                        </div>
                        <div class="footer-contact-row">
                            <span class="footer-label">Email</span>
                            <a href="mailto:<?= htmlspecialchars(APP_EMAIL) ?>"><?= htmlspecialchars(APP_EMAIL) ?></a>
                        </div>
                    </div>
                </div>
            </div>

            <div class="footer-bottom">
                <span>© <?= date('Y') ?> <?= htmlspecialchars(APP_NAME) ?>. All rights reserved.</span>
                <span class="footer-bottom-right">Sunset Dining & Beachfront Cafe • Hamtic, Antique</span>
            </div>
        </div>
    </footer>

    <!-- Lightbox Modal -->
    <div class="modal-backdrop" id="lightboxModal">
        <button type="button" class="modal-close" id="lightboxClose">✕</button>
        <div style="text-align:center;">
            <img id="lightboxImg" class="lightbox-img" src="" alt="Preview">
            <div id="lightboxCaption" style="margin-top:12px;color:var(--sand);font-weight:600;"></div>
        </div>
    </div>

    <div class="toast" id="toast"></div>

    <script>
        window.ESP_USER = <?= json_encode($user ? [
            'id'        => (int)$user['id'],
            'full_name' => $user['full_name'],
            'email'     => $user['email'],
            'phone'     => $user['phone'],
            'role'      => $user['role'],
        ] : null) ?>;
    </script>
    <script src="assets/js/app.js?v=<?= @filemtime(__DIR__ . '/../assets/js/app.js') ?: time() ?>"></script>
</body>
</html>
