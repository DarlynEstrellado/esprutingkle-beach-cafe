<?php require __DIR__ . '/footer_bar.php'; ?>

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
