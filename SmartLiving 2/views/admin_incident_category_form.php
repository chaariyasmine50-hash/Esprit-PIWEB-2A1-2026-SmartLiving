<?php
/**
 * Backoffice: create or update an incident category.
 * Expects: $user, $editCategory (?IncidentCategory), $errors, $old, $csrfToken.
 */
require_once __DIR__ . '/partials/helpers.php';
ob_start();
$isEdit = $editCategory !== null;
$old = $old ?? [];
$nameValue = is_string($old['name'] ?? null) ? $old['name'] : '';
$descriptionValue = is_string($old['description'] ?? null) ? $old['description'] : '';
$activeValue = in_array($old['is_active'] ?? null, ['0', '1'], true)
    ? $old['is_active']
    : '1';
$formAction = $isEdit
    ? 'index.php?action=admin_category_edit&amp;id=' . $editCategory->getId()
    : 'index.php?action=admin_category_create';
?>
<div class="ph">
    <div>
        <p class="crumb">Admin / Incident categories / <?= $isEdit ? 'Edit' : 'New' ?></p>
        <h1><?= $isEdit ? 'Edit category' : 'Add a category' ?></h1>
        <p>Category names must be unique. Deactivating a category keeps its existing incident history.</p>
    </div>
    <a href="index.php?action=admin_incident_categories" class="btn btn-light">Back to categories</a>
</div>

<div class="grid-form">
    <div class="panel">
        <h3><?= $isEdit ? 'Category information' : 'New category' ?></h3>
        <p class="sub">Complete the category details below.</p>
        <?php $alertErrors = $errors ?? []; $flash = null; require __DIR__ . '/partials/alerts.php'; ?>

        <form method="POST" action="<?= $formAction ?>" novalidate data-validate>
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

            <div class="field">
                <label for="category-name">Category name</label>
                <input id="category-name" name="name" value="<?= e($nameValue) ?>"
                       minlength="3" maxlength="100" required
                       data-rules="required|min:3|max:100">
                <small class="err"></small>
            </div>

            <div class="field">
                <label for="category-description">Description</label>
                <textarea id="category-description" name="description" maxlength="1000"
                          data-rules="max:1000"><?= e($descriptionValue) ?></textarea>
                <small class="err"></small>
            </div>

            <div class="field">
                <label for="category-active">Status</label>
                <select id="category-active" name="is_active" required data-rules="required|active">
                    <option value="1" <?= $activeValue === '1' ? 'selected' : '' ?>>Active</option>
                    <option value="0" <?= $activeValue === '0' ? 'selected' : '' ?>>Inactive</option>
                </select>
                <small class="err"></small>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">
                    <?= icon('check', 18) ?> <?= $isEdit ? 'Save changes' : 'Create category' ?>
                </button>
                <a href="index.php?action=admin_incident_categories" class="btn btn-light">Cancel</a>
            </div>
        </form>
    </div>

    <div class="panel">
        <h3>Category status</h3>
        <p class="sub">Inactive categories remain visible to administrators but are not offered for new incidents.</p>
        <div class="ai"><?= icon('tag', 18) ?><div>Categories already used by incidents cannot be deleted.</div></div>
    </div>
</div>
<?php
$content = ob_get_clean();
$title = $isEdit ? 'Edit category' : 'Add category';
$activePage = 'categories';
require __DIR__ . '/layout_admin.php';
