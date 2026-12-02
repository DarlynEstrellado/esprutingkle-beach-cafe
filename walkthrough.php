<?php
$pageTitle = 'Virtual Walkthrough';
$activeNav = 'walkthrough';
require __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/walkthrough_data.php';

$wtStops = get_walkthrough_stops();
$firstStop = $wtStops[0] ?? null;
$totalStops = count($wtStops);
$firstFee = (float)($firstStop['consumable_fee'] ?? 0);
$firstFeeText = $firstFee > 0 ? '₱' . number_format($firstFee, 2) . ' consumable' : 'No minimum fee';
$firstCapMeta = !empty($firstStop['capacity_max'])
    ? sprintf('Seats %d–%d guests • %s', (int)$firstStop['capacity_min'], (int)$firstStop['capacity_max'], $firstFeeText)
    : $firstFeeText;
$firstReserveUrl = !empty($firstStop['zone_id']) ? 'reserve.php?zone=' . (int)$firstStop['zone_id'] : 'reserve.php';
?>

<main class="section" style="padding-top:112px;min-height:calc(100vh - 140px);">
    <div class="container">
        <div class="section-header">
            <div>
                <span class="section-tag">Interactive Virtual Walkthrough</span>
                <h1 class="section-title">Walk Through Esprutingkle Beach Cafe</h1>
                <p class="section-subtitle">
                    Explore all <?= $totalStops ?> stops of our beachfront venue in Villavert-Jimenez, Hamtic, Antique. Click the glowing hotspot pins to inspect every area before reserving.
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
                <img id="wtMainImg" class="walkthrough-main-img" src="<?= htmlspecialchars($firstStop['image_path'] ?? 'assets/images/SCENERY/PIC7.jpg') ?>" alt="<?= htmlspecialchars($firstStop['title'] ?? 'Virtual Walkthrough Scene') ?>">
                <div class="walkthrough-gradient"></div>
                <div class="walkthrough-topbar">
                    <span class="wt-badge" id="wtStepBadge">STOP 0<?= (int)($firstStop['step_number'] ?? 1) ?> / 0<?= $totalStops ?></span>
                    <span class="wt-badge" id="wtVibeBadge"><?= htmlspecialchars($firstStop['vibe_tag'] ?? 'Entrance & Arrival') ?></span>
                </div>
                <div id="wtHotspotsLayer">
                    <?php foreach (($firstStop['hotspots'] ?? []) as $i => $hs): ?>
                        <div class="wt-hotspot" style="left:<?= (float)$hs['x'] ?>%;top:<?= (float)$hs['y'] ?>%;" data-hs="<?= $i ?>">
                            <div class="wt-hotspot-dot"><?= $i + 1 ?></div>
                            <div class="wt-hotspot-tip">
                                <strong><?= htmlspecialchars($hs['label'] ?? '') ?></strong>
                                <span><?= htmlspecialchars($hs['note'] ?? '') ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="wt-controls-bar">
                    <span style="font-size:0.84rem;color:#FFFDF5;background:rgba(31,52,64,0.85);padding:6px 12px;border-radius:999px;">
                        💡 Hover or click the glowing markers to explore features
                    </span>
                    <button type="button" class="btn btn-sm btn-outline" id="wtZoomBtn">🔍 Fullscreen View</button>
                </div>
            </div>

            <div class="walkthrough-panel">
                <div>
                    <span class="section-tag" id="wtBestTime">Best Time: <?= htmlspecialchars($firstStop['best_time'] ?? '4:30 PM – 6:00 PM (Golden Hour)') ?></span>
                    <h2 id="wtTitle" style="font-family:var(--font-display);font-size:1.55rem;margin:0 0 6px;line-height:1.2;">
                        <?= htmlspecialchars($firstStop['title'] ?? 'Bougainvillea Gate & Sunset Pathway') ?>
                    </h2>
                    <p id="wtSubtitle" style="margin:0 0 12px;color:var(--sunset);font-weight:700;font-size:0.9rem;">
                        <?= htmlspecialchars($firstStop['subtitle'] ?? '') ?>
                    </p>
                    <p id="wtStory" style="margin:0 0 16px;color:var(--text-muted);font-size:0.9rem;line-height:1.6;">
                        <?= htmlspecialchars($firstStop['story'] ?? '') ?>
                    </p>
                    <?php if (!empty($firstStop['secondary_image'])): ?>
                        <img id="wtSecondaryImg" class="wt-secondary-thumb" src="<?= htmlspecialchars($firstStop['secondary_image']) ?>" alt="<?= htmlspecialchars($firstStop['title'] ?? 'Alternate Angle') ?>">
                    <?php else: ?>
                        <img id="wtSecondaryImg" class="wt-secondary-thumb" src="assets/images/SCENERY/PIC12.jpg" alt="Alternate Angle" style="display:none;">
                    <?php endif; ?>
                </div>

                <div>
                    <div id="wtZoneBox" style="background:var(--ivory);border:1.5px solid var(--gold);border-radius:12px;padding:12px 14px;margin-bottom:14px;font-size:0.86rem;">
                        <strong id="wtZoneName" style="color:var(--navy);display:block;"><?= htmlspecialchars($firstStop['zone_name'] ?? 'Esprutingkle Beach Area') ?></strong>
                        <span id="wtZoneMeta" style="color:var(--text-muted);"><?= htmlspecialchars($firstCapMeta) ?></span>
                    </div>
                    <button type="button" class="btn btn-primary btn-block" id="wtReserveSpotBtn" data-reserve-url="<?= htmlspecialchars($firstReserveUrl) ?>">
                        Reserve This Spot →
                    </button>
                </div>
            </div>
        </div>

        <div class="wt-steps-rail" id="wtStepsRail">
            <?php foreach ($wtStops as $idx => $st): ?>
                <button type="button" class="wt-step-btn <?= $idx === 0 ? 'active' : '' ?>" data-idx="<?= $idx ?>">
                    <span class="wt-step-num">STOP 0<?= (int)$st['step_number'] ?></span>
                    <span class="wt-step-name"><?= htmlspecialchars($st['title']) ?></span>
                </button>
            <?php endforeach; ?>
        </div>
    </div>
</main>

<script>
    window.ESP_WALKTHROUGH_STOPS = <?= json_encode($wtStops, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
