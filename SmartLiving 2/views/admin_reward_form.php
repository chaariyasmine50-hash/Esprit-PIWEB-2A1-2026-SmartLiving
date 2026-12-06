<?php
// Back office - create / edit a reward
// Expects: $user (UserModel), $editReward (?RewardModel), $packs (PackModel[]), $icons (array),
//          $errors (array), $old (array), $csrfToken (string)
require_once __DIR__ . '/partials/helpers.php';
ob_start();
$isEdit = $editReward !== null;
$action = $isEdit ? 'index.php?action=admin_reward_edit&amp;id=' . $editReward->getId() : 'index.php?action=admin_reward_create';
?>
<div class="ph">
    <div>
        <p class="crumb">Admin / Green rewards / Rewards / <?= $isEdit ? 'Edit' : 'New' ?></p>
        <h1><?= $isEdit ? 'Edit reward' : 'Add a reward' ?></h1>
        <p>Choose the pack and the number of green points needed to unlock it.</p>
    </div>
    <a href="index.php?action=admin_rewards" class="btn btn-light">Back to rewards</a>
</div>

<?php if (empty($packs)): ?>
    <div class="alert alert-error"><?= icon('alert', 18) ?><div>Create a pack first: every reward belongs to a pack. <a href="index.php?action=admin_pack_create">Add a pack</a></div></div>
<?php else: ?>
<div class="grid-form">
    <div class="panel">
        <h3><?= $isEdit ? e($editReward->getName()) : 'Reward information' ?></h3>
        <p class="sub">Fields with * are required.</p>
        <?php $alertErrors = $errors ?? []; $flash = null; require __DIR__ . '/partials/alerts.php'; ?>

        <form method="POST" action="<?= $action ?>" novalidate data-validate>
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

            <div class="field">
                <label for="name">Name *</label>
                <input id="name" name="name" maxlength="150" value="<?= e($old['name'] ?? '') ?>" data-rules="required|min:3|max:150">
                <small class="err"></small>
            </div>
            <div class="field">
                <label for="description">Description</label>
                <textarea id="description" name="description" maxlength="500" data-rules="max:500"><?= e($old['description'] ?? '') ?></textarea>
                <small class="err"></small>
            </div>
            <div class="row2">
                <div class="field">
                    <label for="pack_id">Pack *</label>
                    <select id="pack_id" name="pack_id" data-rules="required">
                        <option value="">Choose a pack</option>
                        <?php foreach ($packs as $p): ?>
                            <option value="<?= $p->getId() ?>" <?= (int) ($old['pack_id'] ?? 0) === $p->getId() ? 'selected' : '' ?>>P<?= $p->getLevel() ?> · <?= e($p->getName()) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <small class="err"></small>
                </div>
                <div class="field">
                    <label for="required_points">Required points *</label>
                    <input id="required_points" name="required_points" inputmode="numeric" value="<?= e($old['required_points'] ?? '') ?>" data-rules="required|points">
                    <small class="err"></small>
                </div>
            </div>

            <div class="field">
                <span class="label-like">Icon *</span>
                <div class="icon-picker">
                    <?php foreach ($icons as $ic): ?>
                        <label class="icon-opt">
                            <input type="radio" name="icon" value="<?= e($ic) ?>" <?= ($old['icon'] ?? 'gift') === $ic ? 'checked' : '' ?>>
                            <span title="<?= e($ic) ?>"><?= icon($ic, 20) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary"><?= icon('check', 18) ?> <?= $isEdit ? 'Save changes' : 'Create reward' ?></button>
                <a href="index.php?action=admin_rewards" class="btn btn-light">Cancel</a>
            </div>
        </form>
    </div>

    <div class="panel">
        <h3>Packs</h3>
        <p class="sub">Points already used in each pack</p>
        <div class="mini">
            <?php foreach ($packs as $p): ?>
                <div class="r"><span><span class="swatch" style="background:<?= e($p->getColor()) ?>"></span> P<?= $p->getLevel() ?> · <?= e($p->getName()) ?></span><b><?= $p->getRewardCount() ?> · goal <?= $p->getGoal() ?> pts</b></div>
            <?php endforeach; ?>
        </div>
        <div class="ai" style="margin-top:16px"><?= icon('alert', 18) ?><div>Two rewards of the same pack cannot have the same number of points.</div></div>
    </div>
</div>
<?php endif; ?>
<?php
$content = ob_get_clean();
$title = $isEdit ? 'Edit reward' : 'Add reward';
$activePage = 'rewards';
require __DIR__ . '/layout_admin.php';
