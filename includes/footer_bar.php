    <footer class="footer site-footer">
        <div class="container">
            <div class="footer-main-row">
                <a href="index.php" class="footer-brand">
                    <div class="brand-mark">E</div>
                    <div>
                        <div class="brand-title"><?= htmlspecialchars(APP_NAME) ?></div>
                        <div class="brand-sub"><?= htmlspecialchars(APP_LOCATION) ?> • <?= htmlspecialchars(APP_HOURS) ?></div>
                    </div>
                </a>

                <div class="footer-action-btns">
                    <a href="reserve.php" class="f-btn f-btn-gold">Reserve Now</a>
                    <a href="tel:<?= htmlspecialchars(APP_PHONE) ?>" class="f-btn f-btn-aqua">📞 <?= htmlspecialchars(APP_PHONE) ?></a>
                    <a href="mailto:<?= htmlspecialchars(APP_EMAIL) ?>" class="f-btn f-btn-glass">✉️ Email</a>
                    <a href="<?= htmlspecialchars(APP_FACEBOOK) ?>" target="_blank" rel="noopener noreferrer" class="f-btn f-btn-glass">Facebook ↗</a>
                </div>
            </div>

            <nav class="footer-pill-nav" aria-label="Footer Navigation">
                <a href="index.php" class="f-nav-pill">Home</a>
                <a href="walkthrough.php" class="f-nav-pill">Walkthrough</a>
                <a href="spaces.php" class="f-nav-pill">Beach Spaces</a>
                <a href="menu.php" class="f-nav-pill">Full Menu</a>
                <a href="gallery.php" class="f-nav-pill">Gallery</a>
                <a href="customer.php" class="f-nav-pill">My Bookings</a>
                <a href="contact.php" class="f-nav-pill">Contact</a>
            </nav>

            <div class="footer-bottom">
                <span>© <?= date('Y') ?> <?= htmlspecialchars(APP_NAME) ?>. All rights reserved.</span>
                <span class="footer-bottom-right"><?= htmlspecialchars(APP_EMAIL) ?> • Sunset Dining in Hamtic, Antique</span>
            </div>
        </div>
    </footer>
