<?php
$pageTitle = 'Virtual Walkthrough';
$activeNav = 'walkthrough';
require __DIR__ . '/includes/header.php';
?>

<main class="section" style="padding-top:112px;min-height:calc(100vh - 140px);">
    <div class="container">
        <div class="section-header">
            <div>
                <span class="section-tag">Interactive Virtual Walkthrough</span>
                <h1 class="section-title">Walk Through Esprutingkle Beach Cafe</h1>
                <p class="section-subtitle">
                    Explore all 7 stops of our beachfront venue in Villavert-Jimenez, Hamtic, Antique. Click the glowing hotspot pins to inspect every area before reserving.
                </p>
            </div>
            <div style="display:flex;gap:10px;flex-wrap:wrap;">
                <button type="button" class="btn btn-outline btn-sm" id="wtAutoBtn">▶ Auto Tour</button>
                <button type="button" class="btn btn-outline btn-sm" id="wtPrevBtn">← Prev</button>
                <button type="button" class="btn btn-primary btn-sm" id="wtNextBtn">Next Stop →</button>
            </div>
        </div>

        <div class="walkthrough-shell">
            <div class="walkthrough-stage" id="wtStage">
                <img id="wtMainImg" class="walkthrough-main-img" src="assets/images/SCENERY/PIC7.jpg" alt="Virtual Walkthrough Scene">
                <div class="walkthrough-gradient"></div>
                <div class="walkthrough-topbar">
                    <span class="wt-badge" id="wtStepBadge">STOP 01 / 07</span>
                    <span class="wt-badge" id="wtVibeBadge">Entrance & Arrival</span>
                </div>
                <div id="wtHotspotsLayer"></div>
                <div class="wt-controls-bar">
                    <span style="font-size:0.84rem;color:#FFFDF5;background:rgba(31,52,64,0.85);padding:6px 12px;border-radius:999px;">
                        💡 Hover or click the glowing markers to explore features
                    </span>
                    <button type="button" class="btn btn-sm btn-outline" id="wtZoomBtn">🔍 Fullscreen View</button>
                </div>
            </div>

            <div class="walkthrough-panel">
                <div>
                    <span class="section-tag" id="wtBestTime">Best Time: 4:30 PM – 6:00 PM</span>
                    <h2 id="wtTitle" style="font-family:var(--font-display);font-size:1.6rem;margin:0 0 6px;">Loading tour...</h2>
                    <p id="wtSubtitle" style="margin:0 0 14px;color:var(--sunset);font-weight:700;font-size:0.9rem;"></p>
                    <p id="wtStory" style="margin:0 0 16px;color:var(--text-muted);font-size:0.92rem;"></p>
                    <img id="wtSecondaryImg" class="wt-secondary-thumb" src="assets/images/SCENERY/PIC12.jpg" alt="Alternate Angle">
                </div>

                <div>
                    <div id="wtZoneBox" style="background:var(--ivory);border:1.5px solid var(--gold);border-radius:12px;padding:12px 14px;margin-bottom:14px;font-size:0.86rem;">
                        <strong id="wtZoneName" style="color:var(--navy);display:block;">Beachfront Area</strong>
                        <span id="wtZoneMeta" style="color:var(--text-muted);">Capacity & Fee</span>
                    </div>
                    <button type="button" class="btn btn-primary btn-block" id="wtReserveSpotBtn">
                        Reserve This Spot →
                    </button>
                </div>
            </div>
        </div>

        <div class="wt-steps-rail" id="wtStepsRail"></div>
    </div>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
