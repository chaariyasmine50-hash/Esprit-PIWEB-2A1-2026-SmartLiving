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
<div class="urban-reporting-page urban-reporting-admin ur-category-form">
<header class="ph ur-admin-heading">
    <div>
        <p class="crumb"><?= i18n_text('Admin / Incident categories /') ?> <?= i18n_text($isEdit ? 'Edit' : 'New') ?></p>
        <h1><?= i18n_text($isEdit ? 'Edit category' : 'Add a category') ?></h1>
        <p><?= i18n_text('Category names must be unique. Deactivating a category keeps its existing incident history.') ?></p>
</div>
    <a href="index.php?action=admin_incident_categories" class="btn btn-light"><?= i18n_text('Back to categories') ?></a>
</header>

<div class="grid-form ur-category-form-grid">
    <div class="panel ur-category-edit-panel">
        <h3><?= i18n_text($isEdit ? 'Category information' : 'New category') ?></h3>
        <p class="sub"><?= i18n_text('Complete the category details below.') ?></p>
        <?php $alertErrors = $errors ?? []; $flash = null; require __DIR__ . '/partials/alerts.php'; ?>

        <form method="POST" action="<?= $formAction ?>" novalidate data-validate>
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

            <div class="field">
                <label for="category-name"><?= i18n_text('Category name') ?></label>
                <input id="category-name" name="name" value="<?= e($nameValue) ?>"
                       minlength="3" maxlength="100" required
                       data-rules="required|min:3|max:100">
                <small class="err"></small>
            </div>

            <div class="field">
                <label for="category-description"><?= i18n_text('Description') ?></label>
                <textarea id="category-description" name="description" maxlength="1000"
                          data-rules="max:1000"><?= e($descriptionValue) ?></textarea>
                <small class="err"></small>
            </div>

            <div class="field">
                <label for="category-active"><?= i18n_text('Status') ?></label>
                <select id="category-active" name="is_active" required data-rules="required|active">
                    <option value="1" data-i18n-key="Active" <?= $activeValue === '1' ? 'selected' : '' ?>><?= e(i18n_translate('Active')) ?></option>
                    <option value="0" data-i18n-key="Inactive" <?= $activeValue === '0' ? 'selected' : '' ?>><?= e(i18n_translate('Inactive')) ?></option>
                </select>
                <small class="err"></small>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">
                    <?= icon('check', 18) ?> <?= i18n_text($isEdit ? 'Save changes' : 'Create category') ?>
                </button>
                <a href="index.php?action=admin_incident_categories" class="btn btn-light"><?= i18n_text('Cancel') ?></a>
            </div>
        </form>
    </div>

    <div class="panel ur-category-state-panel">
        <h3><?= i18n_text('Category status') ?></h3>
        <p class="sub"><?= i18n_text('Inactive categories remain visible to administrators but are not offered for new incidents.') ?></p>
        <div class="ai"><?= icon('tag', 18) ?><div><?= i18n_text('Categories already used by incidents cannot be deleted.') ?></div></div>
</div>
</div>
 </div>
<?php
$content = ob_get_clean();
$title = $isEdit ? 'Edit category' : 'Add category';
$activePage = 'categories';
$layoutBodyClass = 'admin-urban-reporting';
require __DIR__ . '/layout_admin.php';
