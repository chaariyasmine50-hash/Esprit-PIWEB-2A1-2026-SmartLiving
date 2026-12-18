<?php
// Front office - one campaign: progress, donate form, last donations
require_once __DIR__ . '/partials/helpers.php';
require_once __DIR__ . '/partials/module_ui.php';
ob_start();
$money = $campaign->isMoney();
?>
<link rel="stylesheet" href="views/assets/css/modules.css">

<section class="page-head"><div class="container">
    <p class="crumbs"><a href="index.php?action=campaigns">Donations</a> / <?= e(CampaignController::TYPES[$campaign->getType()] ?? '') ?></p>
    <h1><?= e($campaign->getTitle()) ?></h1>
    <p><?= icon('clock', 16) ?> Until <?= e(date('d M Y', strtotime($campaign->getEndDate()))) ?> · <?= $campaign->getDonationCount() ?> donation(s)</p>
</div></section>

<section class="block"><div class="container">
    <?php $alertErrors = $errors ?? []; require __DIR__ . '/partials/alerts.php'; ?>
    <div class="layout-side">
        <div>
            <div class="card">
                <p class="m-desc"><?= nl2br(e($campaign->getDescription())) ?></p>
                <?= progress_bar($campaign->getProgress(), '#DB2777') ?>
                <p><b><?= e($campaign->format($campaign->getCollectedAmount())) ?></b> <span class="muted">collected of <?= e($campaign->format($campaign->getGoalAmount())) ?> (<?= $campaign->getProgress() ?>%)</span></p>
            </div>
            <div class="card">
                <h3>Last donations</h3>
                <ul class="m-donors">
                    <?php foreach ($donations as $d): ?>
                        <li><span class="avatar"><?= icon('heart', 14) ?></span><div><b><?= e($d->getDisplayName()) ?></b> · <?= e($d->getFormattedAmount()) ?><?php if ($d->getMessage()): ?><br><small class="muted">“<?= e($d->getMessage()) ?>”</small><?php endif; ?></div><small class="muted"><?= e(date('d M', strtotime($d->getDonatedAt()))) ?></small></li>
                    <?php endforeach; ?>
                    <?php if (empty($donations)): ?><li class="muted">No donation yet. Be the first!</li><?php endif; ?>
                </ul>
            </div>
        </div>
        <aside class="side-col">
            <div class="card">
                <h3><?= $money ? 'Make a donation' : 'Give items' ?></h3>
                <?php if ($campaign->isOpen()): ?>
                    <form method="POST" action="index.php?action=campaign_donate&amp;id=<?= $campaign->getId() ?>" novalidate data-validate>
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                        <div class="field">
                            <label for="amount"><?= $money ? 'Amount (DT) *' : 'Number of items *' ?></label>
                            <input id="amount" name="amount" inputmode="decimal" value="<?= e($old['amount'] ?? '') ?>" data-rules="required|<?= $money ? 'amount' : 'items' ?>">
                            <small class="err"></small>
                        </div>
                        <div class="field">
                            <label for="message">Message (optional)</label>
                            <input id="message" name="message" maxlength="255" value="<?= e($old['message'] ?? '') ?>" data-rules="max:255">
                            <small class="err"></small>
                        </div>
                        <label class="m-checkline"><input type="checkbox" name="is_anonymous" value="1" <?= isset($old['is_anonymous']) ? 'checked' : '' ?>> Donate anonymously</label>
                        <button type="submit" class="btn btn-primary btn-block"><?= icon('heart', 16) ?> <?= $money ? 'Donate' : 'Give' ?></button>
                    </form>
                    <p class="muted small"><?= $money ? '1 green point for every 10 DT.' : '2 green points per item.' ?> (max <?= DonationController::MAX_POINTS ?>)</p>
                <?php else: ?>
                    <p class="muted"><?= icon('lock', 16) ?> This campaign is closed.</p>
                <?php endif; ?>
            </div>
        </aside>
    </div>
</div></section>
<?php
$content = ob_get_clean();
$title = $campaign->getTitle() . ' - Donations';
$activePage = 'campaigns';
require __DIR__ . '/layout.php';
