<?php
// Back office - create / edit a campaign
require_once __DIR__ . '/partials/helpers.php';
ob_start();
$isEdit = $editCampaign !== null;
?>
<link rel="stylesheet" href="views/assets/css/modules_admin.css">

<section class="ph"><div><p class="crumb"><a href="index.php?action=admin_campaigns">Admin / Campaigns</a> / <?= $isEdit ? 'Edit' : 'New' ?></p><h1><?= $isEdit ? 'Edit the campaign' : 'New campaign' ?></h1></div></section>

<section class="panel ma-form">
    <?php $alertErrors = $errors; $flash = null; require __DIR__ . '/partials/alerts.php'; ?>
    <form method="POST" action="index.php?action=<?= $isEdit ? 'admin_campaign_edit&amp;id=' . $editCampaign->getId() : 'admin_campaign_create' ?>" novalidate data-validate>
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
        <div class="field"><label for="title">Title *</label><input id="title" name="title" maxlength="150" value="<?= e($old['title'] ?? '') ?>" data-rules="required|min:5|max:150"><small class="err"></small></div>
        <div class="field"><label for="description">Description *</label><textarea id="description" name="description" rows="4" maxlength="2000" data-rules="required|min:15|max:2000"><?= e($old['description'] ?? '') ?></textarea><small class="err"></small></div>
        <div class="row2">
            <div class="field"><label for="type">Type *</label><select id="type" name="type"><?php foreach (CampaignController::TYPES as $k => $l): ?><option value="<?= $k ?>" <?= ($old['type'] ?? '') === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
            <div class="field"><label for="goal_amount">Goal (DT or number of items) *</label><input id="goal_amount" name="goal_amount" inputmode="decimal" value="<?= e($old['goal_amount'] ?? '') ?>" data-rules="required|goal"><small class="err"></small></div>
        </div>
        <div class="row2">
            <div class="field"><label for="end_date">End date *</label><input id="end_date" name="end_date" type="date" value="<?= e($old['end_date'] ?? '') ?>" data-rules="required<?= $isEdit ? '' : '|futuredate' ?>"><small class="err"></small></div>
            <?php if ($isEdit): ?>
            <div class="field"><label for="status">Status</label><select id="status" name="status"><?php foreach (CampaignController::STATUSES as $k => $l): ?><option value="<?= $k ?>" <?= ($old['status'] ?? '') === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
            <?php endif; ?>
        </div>
        <button type="submit" class="btn btn-primary"><?= icon('check', 16) ?> <?= $isEdit ? 'Save' : 'Create the campaign' ?></button>
        <a href="index.php?action=admin_campaigns" class="btn btn-light">Cancel</a>
    </form>
</section>
<?php
$content = ob_get_clean();
$title = $isEdit ? 'Edit campaign' : 'New campaign';
$activePage = 'campaigns';
require __DIR__ . '/layout_admin.php';
