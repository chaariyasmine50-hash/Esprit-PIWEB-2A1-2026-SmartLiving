<?php
// Leaderboard podium (Advanced Feature). Expects: $leaders (array of user rows)
require_once __DIR__ . '/helpers.php';

$places = [1 => 'second', 0 => 'first', 2 => 'third']; // display order: 2 - 1 - 3
$me = (int) ($_SESSION['user_id'] ?? 0);
?>
<div class="podium-card">
    <div class="podium-head">
        <span class="af-tag">Advanced feature</span>
        <h2>Top green citizens</h2>
        <p class="muted">The three citizens with the most green points this year.</p>
    </div>

    <?php if (empty($leaders)): ?>
        <p class="muted center">No citizens yet.</p>
    <?php else: ?>
        <div class="podium">
            <?php foreach ($places as $i => $place): ?>
                <?php if (!isset($leaders[$i])) { continue; } $l = $leaders[$i]; ?>
                <div class="podium-col <?= $place ?> <?= (int) $l['id'] === $me ? 'is-me' : '' ?>">
                    <div class="podium-avatar"><?= e(strtoupper(mb_substr($l['first_name'], 0, 1) . mb_substr($l['last_name'], 0, 1))) ?></div>
                    <b><?= e($l['first_name'] . ' ' . $l['last_name']) ?></b>
                    <small><?= (int) $l['points'] ?> pts<?= (int) $l['id'] === $me ? ' · You' : '' ?></small>
                    <div class="podium-step"><span><?= $i + 1 ?></span></div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
