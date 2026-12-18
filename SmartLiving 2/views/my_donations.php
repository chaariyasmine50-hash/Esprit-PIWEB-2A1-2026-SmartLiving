<?php
// Front office - my donations
require_once __DIR__ . '/partials/helpers.php';
ob_start();
?>
<link rel="stylesheet" href="views/assets/css/modules.css">

<section class="page-head"><div class="container">
    <p class="crumbs"><a href="index.php?action=campaigns">Donations</a> / Mine</p>
    <h1>My donations</h1>
    <p>Thank you for your generosity!</p>
</div></section>

<section class="block"><div class="container m-narrow">
    <?php $alertErrors = []; require __DIR__ . '/partials/alerts.php'; ?>
    <div class="card">
        <?php if (empty($donations)): ?>
            <p class="muted">You have not donated yet. <a href="index.php?action=campaigns">See the campaigns</a>.</p>
        <?php else: ?>
            <ul class="m-donors">
                <?php foreach ($donations as $d): ?>
                    <li><span class="avatar"><?= icon('heart', 14) ?></span>
                        <div><a href="index.php?action=campaign&amp;id=<?= $d->getCampaignId() ?>"><b><?= e($d->getCampaignTitle()) ?></b></a><br><small class="muted"><?= e($d->getFormattedAmount()) ?><?= $d->isAnonymous() ? ' · anonymous' : '' ?></small></div>
                        <small class="muted"><?= e(date('d M Y', strtotime($d->getDonatedAt()))) ?></small></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</div></section>
<?php
$content = ob_get_clean();
$title = 'My donations - Smart Living';
$activePage = 'campaigns';
require __DIR__ . '/layout.php';
