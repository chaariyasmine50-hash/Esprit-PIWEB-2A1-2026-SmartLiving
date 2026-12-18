<?php
/**
 * Backoffice: list and manage incident categories.
 * Expects: $user, $categories (IncidentCategory[]), $flash, $csrfToken.
 */
require_once __DIR__ . '/partials/helpers.php';
ob_start();
?>
<div class="urban-reporting-page urban-reporting-admin ur-category-admin">
<header class="ph ur-admin-heading">
    <div>
        <p class="crumb"><?= i18n_text('Admin / Urban Reporting') ?></p>
        <h1><?= i18n_text('Incident categories') ?></h1>
        <p><?= i18n_text('Manage the categories citizens can select when reporting an incident.') ?></p>
    </div>
    <a href="index.php?action=admin_category_create" class="btn btn-primary"><?= icon('plus', 18) ?> <?= i18n_text('Add category') ?></a>
</header>

<?php $alertErrors = []; require __DIR__ . '/partials/alerts.php'; ?>

<div class="panel ur-category-admin-panel">
    <div class="hd">
        <div>
            <h3><?= i18n_text('All categories') ?></h3>
            <p class="sub" style="margin:0"><?= i18n_text(':count category(ies)', ['count' => count($categories)]) ?></p>
        </div>
    </div>

    <?php if ($categories): ?>
        <div class="ur-admin-category-grid">
            <?php foreach ($categories as $category): ?>
                <article class="ur-admin-category-card">
                    <div class="ur-admin-category-card-head">
                        <div>
                            <span class="ur-category-reference"><?= i18n_text('Category') ?> #<?= $category->getId() ?></span>
                            <h2><?= e($category->getName()) ?></h2>
                        </div>
                        <span class="tag <?= $category->getIsActive() ? 't-green' : 't-gray' ?>">
                            <?= i18n_enum($category->getIsActive() ? 'ACTIVE' : 'INACTIVE') ?>
                        </span>
                    </div>
                    <p class="ur-admin-category-description">
                        <?= $category->getDescription() !== null && $category->getDescription() !== ''
                            ? e($category->getDescription())
                            : i18n_text('Description') . ': —' ?>
                    </p>
                    <div class="acts ur-category-actions">
                        <a href="index.php?action=admin_category_edit&amp;id=<?= $category->getId() ?>"
                           class="icon-btn e" title="<?= e(i18n_translate('Edit category')) ?>" data-i18n-title="Edit category"
                           aria-label="<?= e(i18n_translate('Edit category')) ?>" data-i18n-aria-label="Edit category"><?= icon('edit', 16) ?></a>
                        <form method="POST" action="index.php?action=admin_category_toggle" class="inline">
                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                            <input type="hidden" name="id" value="<?= $category->getId() ?>">
                            <input type="hidden" name="is_active" value="<?= $category->getIsActive() ? '0' : '1' ?>">
                            <button type="submit" class="icon-btn"
                                    title="<?= e(i18n_translate($category->getIsActive() ? 'Disable' : 'Enable')) ?>"
                                    data-i18n-title="<?= e($category->getIsActive() ? 'Disable' : 'Enable') ?>"
                                    aria-label="<?= e(i18n_translate($category->getIsActive() ? 'Disable' : 'Enable')) ?>"
                                    data-i18n-aria-label="<?= e($category->getIsActive() ? 'Disable' : 'Enable') ?>">
                                <?= icon($category->getIsActive() ? 'ban' : 'check', 16) ?>
                            </button>
                        </form>
                        <form method="POST" action="index.php?action=admin_category_delete" class="inline"
                              data-confirm="<?= e(i18n_translate('Delete this category? Categories used by incidents cannot be deleted.')) ?>"
                              data-i18n-confirm="Delete this category? Categories used by incidents cannot be deleted.">
                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                            <input type="hidden" name="id" value="<?= $category->getId() ?>">
                            <button type="submit" class="icon-btn d" title="<?= e(i18n_translate('Delete category')) ?>"
                                    data-i18n-title="Delete category" aria-label="<?= e(i18n_translate('Delete category')) ?>"
                                    data-i18n-aria-label="Delete category"><?= icon('trash', 16) ?></button>
                        </form>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <p class="empty ur-category-empty"><?= i18n_text('No incident categories have been created.') ?></p>
    <?php endif; ?>
</div>
</div>
<?php
$content = ob_get_clean();
$title = 'Incident categories';
$activePage = 'categories';
$layoutBodyClass = 'admin-urban-reporting';
require __DIR__ . '/layout_admin.php';
