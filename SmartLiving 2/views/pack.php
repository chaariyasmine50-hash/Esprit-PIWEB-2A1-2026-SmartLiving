<?php
// Front office - inside one pack: progress bar + rewards by level
// Expects: $user (UserModel), $step (array from PackController::getStep), $rewards (RewardModel[]), $leaders (array)
require_once __DIR__ . '/partials/helpers.php';
ob_start();

$pack   = $step['pack'];
$points = $user->getPoints();
?>
<section class="page-head"><div class="container">
    <p class="crumbs"><a href="index.php?action=rewards">Green rewards</a> / P<?= $pack->getLevel() ?></p>
    <h1><?= e($pack->getName()) ?></h1>
    <p><?= e($pack->getDescription()) ?></p>
</div></section>

<section class="block"><div class="container narrow-wide">

    <div class="pack-detail" style="--pack:<?= e($pack->getColor()) ?>">
        <div class="progress-head">
            <b><?= min($points, $step['goal']) ?> pts</b>
            <span class="muted"><?= $step['goal'] ?> pts</span>
        </div>
        <div class="big-progress" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= $step['percent'] ?>">
            <i style="width:<?= $step['percent'] ?>%"></i>
        </div>
        <p class="muted small">
            <?php if ($step['completed']): ?>
                You unlocked every reward of this pack. Well done!
            <?php else: ?>
                <?= $step['goal'] - $points ?> more points to complete this pack.
            <?php endif; ?>
        </p>

        <div class="reward-list">
            <?php foreach ($rewards as $r): $open = $points >= $r->getRequiredPoints(); ?>
                <div class="reward-row <?= $open ? 'open' : '' ?>">
                    <div class="reward-pts"><?= $r->getRequiredPoints() ?><small>pts</small></div>
                    <div class="reward-ic"><?= icon($open ? $r->getIcon() : 'lock', 24) ?></div>
                    <div class="reward-txt">
                        <b><?= e($r->getName()) ?></b>
                        <p class="muted"><?= e($r->getDescription()) ?></p>
                    </div>
                    <div>
                        <?php if ($open): ?>
                            <span class="tag t-green"><?= icon('check', 14) ?> Unlocked</span>
                        <?php else: ?>
                            <span class="tag t-gray"><?= $r->getRequiredPoints() - $points ?> pts left</span>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
            <?php if (empty($rewards)): ?>
                <p class="muted center">This pack has no rewards yet.</p>
            <?php endif; ?>
        </div>

        <div class="pack-actions">
            <a href="index.php?action=rewards" class="btn btn-outline">Back to packs</a>
            <?php if ($step['next'] !== null): ?>
                <?php if ($step['completed']): ?>
                    <a href="index.php?action=pack&amp;id=<?= $step['next']->getId() ?>" class="btn btn-primary">
                        Next pack: <?= e($step['next']->getName()) ?> <?= icon('arrow', 18) ?>
                    </a>
                <?php else: ?>
                    <span class="btn btn-disabled" title="Complete this pack to unlock the next one"><?= icon('lock', 16) ?> Next pack</span>
                <?php endif; ?>
            <?php elseif ($step['completed']): ?>
                <span class="tag t-green">You completed every pack. You are a City Champion!</span>
            <?php endif; ?>
            <span class="af-tag">Advanced feature</span>
        </div>
    </div>

    <?php require __DIR__ . '/partials/podium.php'; ?>
</div></section>
<?php
$content = ob_get_clean();
$title = $pack->getName() . ' - Green rewards';
$activePage = 'rewards';
require __DIR__ . '/layout.php';
