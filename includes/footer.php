    <footer class="footer">
        <div class="container">
            <strong style="color:#fff;font-family:var(--font-display);font-size:1.1rem;"><?= htmlspecialchars(APP_NAME) ?></strong>
            <div style="margin:6px 0;"><?= htmlspecialchars(APP_LOCATION) ?> • <?= htmlspecialchars(APP_PHONE) ?> • <?= htmlspecialchars(APP_EMAIL) ?></div>
            <div style="margin:10px 0;display:flex;justify-content:center;gap:16px;flex-wrap:wrap;font-size:0.84rem;">
                <a href="index.php">Home</a>
                <a href="walkthrough.php">Walkthrough</a>
                <a href="spaces.php">Beach Spaces</a>
                <a href="menu.php">Full Menu</a>
                <a href="gallery.php">Gallery</a>
                <a href="reserve.php">Reserve Now</a>
                <a href="contact.php">Contact</a>
            </div>
            <div style="font-size:0.8rem;opacity:0.75;">© <?= date('Y') ?> <?= htmlspecialchars(APP_NAME) ?>. All rights reserved.</div>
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
