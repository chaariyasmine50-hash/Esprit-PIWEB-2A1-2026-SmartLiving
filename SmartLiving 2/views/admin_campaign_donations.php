<?php
// Back office - the donations of one campaign
require_once __DIR__ . '/partials/helpers.php';
require_once __DIR__ . '/partials/module_ui.php';
ob_start();
?>
<link rel="stylesheet" href="views/assets/css/modules_admin.css">

<section class="ph">
    <div><p class="crumb"><a href="index.php?action=admin_campaigns">Admin / Campaigns</a> / Donations</p><h1><?= e($campaign->getTitle()) ?></h1>
        <p><?= e($campaign->format($campaign->getCollectedAmount())) ?> / <?= e($campaign->format($campaign->getGoalAmount())) ?> (<?= $campaign->getProgress() ?>%)</p></div>
    <a href="index.php?action=admin_campaign_edit&amp;id=<?= $campaign->getId() ?>" class="btn btn-light"><?= icon('edit', 16) ?> Edit</a>
</section>

<section class="panel">
    <?= progress_bar($campaign->getProgress(), '#DB2777') ?>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Donor</th><th>Amount</th><th>Message</th><th>Date</th></tr></thead>
            <tbody>
            <?php foreach ($donations as $d): ?>
                <tr>
                    <td><?= e($d->getDisplayName(true)) ?><?= $d->isAnonymous() ? ' ' . mbadge('anonymous', 'gray') : '' ?></td>
                    <td class="nowrap"><b><?= e($d->getFormattedAmount()) ?></b></td>
                    <td><?= e((string) $d->getMessage()) ?></td>
                    <td class="nowrap"><?= e(date('d M Y H:i', strtotime($d->getDonatedAt()))) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($donations)): ?><tr><td colspan="4" class="empty">No donation yet.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php
$content = ob_get_clean();
$title = 'Donations';
$activePage = 'campaigns';
require __DIR__ . '/layout_admin.php';
