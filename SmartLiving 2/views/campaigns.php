<?php
// Front office - open solidarity campaigns
require_once __DIR__ . '/partials/helpers.php';
require_once __DIR__ . '/partials/module_ui.php';
ob_start();
?>
<link rel="stylesheet" href="views/assets/css/modules.css">

<section class="page-head"><div class="container">
    <p class="crumbs">Home / Donations</p>
    <h1>Solidarity campaigns</h1>
    <p>Give money or items to the campaigns of your municipality and win green points.</p>
</div></section>

<section class="block"><div class="container">
    <?php $alertErrors = []; require __DIR__ . '/partials/alerts.php'; ?>
    <div class="m-toolbar">
        <div class="m-chips">
            <a href="index.php?action=campaigns" class="<?= $type === '' ? 'on' : '' ?>">All</a>
            <?php foreach (CampaignController::TYPES as $k => $l): ?><a href="index.php?action=campaigns&amp;type=<?= $k ?>" class="<?= $type === $k ? 'on' : '' ?>"><?= e($l) ?></a><?php endforeach; ?>
        </div>
        <a href="index.php?action=my_donations" class="btn btn-outline"><?= icon('heart', 16) ?> My donations</a>
    </div>

    <?php if (empty($campaigns)): ?>
        <div class="card m-empty"><?= icon('heart', 34) ?><h3>No open campaign right now</h3><p class="muted">Come back soon!</p></div>
    <?php else: ?>
        <div class="m-grid">
            <?php foreach ($campaigns as $c): ?>
                <a class="m-card" href="index.php?action=campaign&amp;id=<?= $c->getId() ?>">
                    <div class="m-line"><span class="m-cat"><?= e(CampaignController::TYPES[$c->getType()] ?? '') ?></span> <span class="muted small"><?= icon('clock', 13) ?> <?= $c->getDaysLeft() ?> days left</span></div>
                    <h3><?= e($c->getTitle()) ?></h3>
                    <p class="muted small"><?= e(mb_strimwidth($c->getDescription(), 0, 120, '…')) ?></p>
                    <?= progress_bar($c->getProgress(), '#DB2777') ?>
                    <p class="small"><b><?= e($c->format($c->getCollectedAmount())) ?></b> <span class="muted">of <?= e($c->format($c->getGoalAmount())) ?> · <?= $c->getProgress() ?>%</span></p>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div></section>
<?php
$content = ob_get_clean();
$title = 'Donations - Smart Living';
$activePage = 'campaigns';
require __DIR__ . '/layout.php';
