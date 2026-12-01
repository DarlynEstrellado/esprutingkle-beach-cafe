<?php
$pageTitle = 'Contact & Location';
$activeNav = 'contact';
require __DIR__ . '/includes/header.php';
?>

<main class="section" style="padding-top:112px;min-height:calc(100vh - 140px);">
    <div class="container">
        <div class="section-header">
            <div>
                <span class="section-tag">Visit Us in Antique</span>
                <h1 class="section-title">Find Esprutingkle Beach Cafe</h1>
                <p class="section-subtitle">
                    Located right along the scenic coast of Villavert-Jimenez, Hamtic, Antique. Walk-ins are welcome, and online reservations guarantee our best sunset lofts!
                </p>
            </div>
            <a href="reserve.php" class="btn btn-primary">Reserve a Table →</a>
        </div>

        <div class="contact-grid">
            <div>
                <div class="contact-item">
                    <div class="contact-icon">📍</div>
                    <div>
                        <strong>Location</strong>
                        <div style="color:var(--text-muted);"><?= htmlspecialchars(APP_LOCATION) ?></div>
                    </div>
                </div>
                <div class="contact-item">
                    <div class="contact-icon">🕒</div>
                    <div>
                        <strong>Opening Hours</strong>
                        <div style="color:var(--text-muted);"><?= htmlspecialchars(APP_HOURS) ?></div>
                    </div>
                </div>
                <div class="contact-item">
                    <div class="contact-icon">📞</div>
                    <div>
                        <strong>Phone / Reservations Hotline</strong>
                        <div><a href="tel:<?= htmlspecialchars(APP_PHONE) ?>" style="color:var(--sunset);font-weight:700;"><?= htmlspecialchars(APP_PHONE) ?></a></div>
                    </div>
                </div>
                <div class="contact-item">
                    <div class="contact-icon">✉️</div>
                    <div>
                        <strong>Official Email</strong>
                        <div><a href="mailto:<?= htmlspecialchars(APP_EMAIL) ?>" style="color:var(--sunset);font-weight:700;"><?= htmlspecialchars(APP_EMAIL) ?></a></div>
                    </div>
                </div>
                <div class="contact-item">
                    <div class="contact-icon">🌐</div>
                    <div>
                        <strong>Facebook Page</strong>
                        <div>
                            <a href="<?= htmlspecialchars(APP_FACEBOOK) ?>" target="_blank" rel="noopener noreferrer" style="color:var(--sand);text-decoration:underline;font-weight:600;">
                                Visit Esprutingkle Beach Cafe on Facebook ↗
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <div>
                <iframe
                    class="map-frame"
                    title="Esprutingkle Beach Cafe Map — Villavert-Jimenez, Hamtic, Antique"
                    loading="lazy"
                    referrerpolicy="no-referrer-when-downgrade"
                    src="https://maps.google.com/maps?q=Villavert-Jimenez,%20Hamtic,%20Antique,%20Philippines&t=&z=14&ie=UTF8&iwloc=&output=embed">
                </iframe>
            </div>
        </div>
    </div>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
