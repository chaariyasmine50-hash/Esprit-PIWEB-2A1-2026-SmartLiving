<?php
// Back office - campaigns
require_once __DIR__ . '/partials/helpers.php';
require_once __DIR__ . '/partials/module_ui.php';
ob_start();
?>
<link rel="stylesheet" href="views/assets/css/modules_admin.css">

<section class="ph">
    <div><p class="crumb">Admin / Donations</p><h1>Campaigns</h1><p>Create solidarity campaigns and follow the donations.</p></div>
    <a href="index.php?action=admin_campaign_create" class="btn btn-primary"><?= icon('plus', 16) ?> New campaign</a>
</section>

<?php $alertErrors = []; require __DIR__ . '/partials/alerts.php'; ?>

<section class="kpis">
    <article class="kpi"><div class="i" style="background:#FCE7F3;color:#DB2777"><?= icon('heart', 26) ?></div><div><b><?= $stats['open'] ?></b><span>Open campaigns</span></div></article>
    <article class="kpi"><div class="i" style="background:#E7F6EC;color:#16A34A"><?= icon('chart', 26) ?></div><div><b><?= e(number_format($stats['money'], 0, '.', ' ')) ?> DT</b><span>Money collected</span></div></article>
    <article class="kpi"><div class="i" style="background:#E8EFFD;color:#2563EB"><?= icon('gift', 26) ?></div><div><b><?= $stats['donations'] ?></b><span>Donations</span></div></article>
    <article class="kpi"><div class="i" style="background:#FFF7E6;color:#B45309"><?= icon('users', 26) ?></div><div><b><?= $stats['donors'] ?></b><span>Donors</span></div></article>
</section>

<section class="panel">
    <div class="hd">
        <div><h3>All campaigns</h3><p class="sub" style="margin:0"><?= count($campaigns) ?> result(s)</p></div>
        <form class="filters" method="GET" action="index.php" role="search">
            <input type="hidden" name="action" value="admin_campaigns">
            <input name="q" type="search" maxlength="100" placeholder="Title…" value="<?= e($q) ?>" aria-label="Search">
            <select name="type" aria-label="Type"><option value="">All types</option><?php foreach (CampaignController::TYPES as $k => $l): ?><option value="<?= $k ?>" <?= $type === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select>
            <button class="btn btn-light" type="submit"><?= icon('filter', 16) ?> Apply</button>
        </form>
    </div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Campaign</th><th>Type</th><th>Progress</th><th>End</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($campaigns as $c): ?>
                <tr>
                    <td><a href="index.php?action=admin_campaign_donations&amp;id=<?= $c->getId() ?>"><b><?= e($c->getTitle()) ?></b></a><br><small class="muted"><?= $c->getDonationCount() ?> donation(s)</small></td>
                    <td><?= e(CampaignController::TYPES[$c->getType()] ?? '') ?></td>
                    <td style="min-width:170px"><small><?= e($c->format($c->getCollectedAmount())) ?> / <?= e($c->format($c->getGoalAmount())) ?></small><?= progress_bar($c->getProgress(), '#DB2777') ?></td>
                    <td class="nowrap"><?= e(date('d M Y', strtotime($c->getEndDate()))) ?></td>
                    <td><?= status_badge($c->getStatus() === 'active' && $c->isEnded() ? 'ended' : $c->getStatus()) ?></td>
                    <td><div class="acts">
                        <a href="index.php?action=admin_campaign_donations&amp;id=<?= $c->getId() ?>" class="icon-btn" title="Donations"><?= icon('eye', 16) ?></a>
                        <a href="index.php?action=admin_campaign_edit&amp;id=<?= $c->getId() ?>" class="icon-btn" title="Edit"><?= icon('edit', 16) ?></a>
                        <form method="POST" action="index.php?action=admin_campaign_delete" class="inline" data-confirm="Delete this campaign?">
                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>"><input type="hidden" name="id" value="<?= $c->getId() ?>">
                            <button type="submit" class="icon-btn d" title="Delete"><?= icon('trash', 16) ?></button>
                        </form>
                    </div></td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($campaigns)): ?><tr><td colspan="6" class="empty">No campaign yet.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php
$content = ob_get_clean();
$title = 'Campaigns';
$activePage = 'campaigns';
require __DIR__ . '/layout_admin.php';
