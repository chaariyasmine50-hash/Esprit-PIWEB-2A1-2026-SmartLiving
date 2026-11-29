<?php
/**
 * Backoffice: list and manage incident categories.
 * Expects: $user, $categories (IncidentCategory[]), $flash, $csrfToken.
 */
require_once __DIR__ . '/partials/helpers.php';
ob_start();
?>
<div class="ph">
    <div>
        <p class="crumb">Admin / Urban Reporting</p>
        <h1>Incident categories</h1>
        <p>Manage the categories citizens can select when reporting an incident.</p>
    </div>
    <a href="index.php?action=admin_category_create" class="btn btn-primary"><?= icon('plus', 18) ?> Add category</a>
</div>

<?php $alertErrors = []; require __DIR__ . '/partials/alerts.php'; ?>

<div class="panel">
    <div class="hd">
        <div>
            <h3>All categories</h3>
            <p class="sub" style="margin:0"><?= count($categories) ?> category(ies)</p>
        </div>
    </div>

    <table>
        <thead>
            <tr><th>Name</th><th>Description</th><th>Status</th><th>Actions</th></tr>
        </thead>
        <tbody>
        <?php foreach ($categories as $category): ?>
            <tr>
                <td><b><?= e($category->getName()) ?></b></td>
                <td><?= e($category->getDescription() ?? '—') ?></td>
                <td>
                    <span class="tag <?= $category->getIsActive() ? 't-green' : 't-gray' ?>">
                        <?= $category->getIsActive() ? 'Active' : 'Inactive' ?>
                    </span>
                </td>
                <td>
                    <div class="acts">
                        <a href="index.php?action=admin_category_edit&amp;id=<?= $category->getId() ?>"
                           class="icon-btn e" title="Edit category"><?= icon('edit', 16) ?></a>
                        <form method="POST" action="index.php?action=admin_category_toggle" class="inline">
                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                            <input type="hidden" name="id" value="<?= $category->getId() ?>">
                            <input type="hidden" name="is_active" value="<?= $category->getIsActive() ? '0' : '1' ?>">
                            <button type="submit" class="icon-btn"
                                    title="<?= $category->getIsActive() ? 'Disable' : 'Enable' ?>">
                                <?= icon($category->getIsActive() ? 'ban' : 'check', 16) ?>
                            </button>
                        </form>
                        <form method="POST" action="index.php?action=admin_category_delete" class="inline"
                              data-confirm="Delete this category? Categories used by incidents cannot be deleted.">
                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                            <input type="hidden" name="id" value="<?= $category->getId() ?>">
                            <button type="submit" class="icon-btn d" title="Delete category"><?= icon('trash', 16) ?></button>
                        </form>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$categories): ?>
            <tr><td colspan="4" class="empty">No incident categories have been created.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>
<?php
$content = ob_get_clean();
$title = 'Incident categories';
$activePage = 'categories';
require __DIR__ . '/layout_admin.php';
