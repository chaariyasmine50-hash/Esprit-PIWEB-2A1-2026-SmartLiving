<?php
// Back office - create / edit a pack
// Expects: $user (UserModel), $editPack (?PackModel), $errors (array), $old (array), $csrfToken (string)
require_once __DIR__ . '/partials/helpers.php';
ob_start();
$isEdit = $editPack !== null;
$action = $isEdit ? 'index.php?action=admin_pack_edit&amp;id=' . $editPack->getId() : 'index.php?action=admin_pack_create';
?>
<div class="ph">
    <div>
        <p class="crumb">Admin / Green rewards / Packs / <?= $isEdit ? 'Edit' : 'New' ?></p>
        <h1><?= $isEdit ? 'Edit pack' : 'Add a pack' ?></h1>
        <p>A pack groups rewards. Citizens unlock packs in the order of their level.</p>
    </div>
    <a href="index.php?action=admin_packs" class="btn btn-light">Back to packs</a>
</div>

<div class="grid-form">
    <div class="panel">
        <h3><?= $isEdit ? e($editPack->getName()) : 'Pack information' ?></h3>
        <p class="sub">Fields with * are required.</p>
        <?php $alertErrors = $errors ?? []; $flash = null; require __DIR__ . '/partials/alerts.php'; ?>

        <form method="POST" action="<?= $action ?>" novalidate data-validate>
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

            <div class="field">
                <label for="name">Name *</label>
                <input id="name" name="name" maxlength="100" value="<?= e($old['name'] ?? '') ?>" data-rules="required|min:3|max:100">
                <small class="err"></small>
            </div>
            <div class="field">
                <label for="description">Description</label>
                <textarea id="description" name="description" maxlength="500" data-rules="max:500"><?= e($old['description'] ?? '') ?></textarea>
                <small class="err"></small>
            </div>
            <div class="row2">
                <div class="field">
                    <label for="level">Level (order) *</label>
                    <input id="level" name="level" inputmode="numeric" value="<?= e($old['level'] ?? '') ?>" data-rules="required|level">
                    <small class="err"></small>
                </div>
                <div class="field">
                    <label for="color">Color *</label>
                    <input type="color" id="color" name="color" value="<?= e($old['color'] ?? '#16A34A') ?>" data-rules="required|hexcolor">
                    <small class="err"></small>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary"><?= icon('check', 18) ?> <?= $isEdit ? 'Save changes' : 'Create pack' ?></button>
                <a href="index.php?action=admin_packs" class="btn btn-light">Cancel</a>
            </div>
        </form>
    </div>

    <div class="panel">
        <h3>How packs work</h3>
        <p class="sub">Business rules</p>
        <div class="ai"><?= icon('grid', 18) ?><div><b>Level</b><br>P1 is open for everyone. P2 opens when the citizen reaches the last reward of P1, and so on.</div></div>
        <div class="ai" style="background:#E7F6EC;color:#14532D"><?= icon('star', 18) ?><div><b>Goal</b><br>The goal of a pack is the points of its most expensive reward. It is calculated automatically.</div></div>
        <div class="ai" style="background:#FDECEC;color:#7F1D1D"><?= icon('trash', 18) ?><div><b>Delete</b><br>Deleting a pack also deletes all its rewards.</div></div>
    </div>
</div>
<?php
$content = ob_get_clean();
$title = $isEdit ? 'Edit pack' : 'Add pack';
$activePage = 'packs';
require __DIR__ . '/layout_admin.php';
