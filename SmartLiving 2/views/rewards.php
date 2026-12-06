<?php
// Front office - Green Rewards: all the packs of the citizen
// Expects: $user (UserModel), $journey (array), $leaders (array), $flash (?array)
require_once __DIR__ . '/partials/helpers.php';
ob_start();
?>
<section class="page-head"><div class="container">
    <p class="crumbs">Home / Green rewards</p>
    <h1>Green rewards</h1>
    <p>Every good action for your city earns green points. Collect them to unlock packs full of rewards.</p>
</div></section>

<section class="block"><div class="container">
    <?php $alertErrors = []; require __DIR__ . '/partials/alerts.php'; ?>

    <div class="points-banner">
        <div>
            <span>Your green points</span>
            <b><?= $user->getPoints() ?> pts</b>
        </div>
        <p>Report a problem, join a green event or support a campaign to earn more points.</p>
    </div>

    <div class="packs">
        <?php foreach ($journey as $i => $step): $p = $step['pack']; ?>
            <article class="pack-card <?= $step['unlocked'] ? '' : 'locked' ?>" style="--pack:<?= e($p->getColor()) ?>">
                <div class="pack-top">
                    <span class="pack-level">P<?= $p->getLevel() ?></span>
                    <?php if ($step['completed']): ?>
                        <span class="tag t-green"><?= icon('check', 14) ?> Completed</span>
                    <?php elseif (!$step['unlocked']): ?>
                        <span class="tag t-gray"><?= icon('lock', 14) ?> Locked</span>
                    <?php else: ?>
                        <span class="tag t-teal">In progress</span>
                    <?php endif; ?>
                </div>

                <?php if ($step['unlocked']): ?>
                    <h3><?= e($p->getName()) ?></h3>
                    <p class="muted"><?= e($p->getDescription()) ?></p>
                    <div class="mini-progress"><i style="width:<?= $step['percent'] ?>%"></i></div>
                    <small class="muted"><?= min($user->getPoints(), $step['goal']) ?> / <?= $step['goal'] ?> pts · <?= $p->getRewardCount() ?> rewards</small>
                    <a href="index.php?action=pack&amp;id=<?= $p->getId() ?>" class="btn btn-primary btn-block"><?= icon('gift', 18) ?> Get my reward</a>
                <?php else: ?>
                    <div class="pack-lock"><?= icon('lock', 46) ?></div>
                    <h3><?= e($p->getName()) ?></h3>
                    <p class="muted">Reach <b><?= $step['start'] ?> pts</b> to unlock this pack.</p>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>

        <?php if (empty($journey)): ?>
            <p class="muted">No reward packs yet. Come back soon!</p>
        <?php endif; ?>
    </div>

    <?php require __DIR__ . '/partials/podium.php'; ?>
</div></section>
<?php
$content = ob_get_clean();
$title = 'Green rewards - Smart Living';
$activePage = 'rewards';
require __DIR__ . '/layout.php';
