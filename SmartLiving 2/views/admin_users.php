<?php

require_once __DIR__ . '/partials/helpers.php';
ob_start();

$me = (int) ($_SESSION['user_id'] ?? 0);
$hasFilters = $q !== '' || $role !== '' || $status !== '';
$roleLabels = ['user' => 'Citizen', 'admin' => 'Administrator'];
?>
<div class="ph">
    <div><p class="crumb"><?= i18n_text('Admin / Users') ?></p><h1><?= i18n_text('Users') ?></h1><p><?= i18n_text('Create, read, update and delete accounts. Manage roles and access.') ?></p></div>
    <a href="index.php?action=admin_user_create" class="btn btn-primary"><?= icon('plus', 18) ?> <?= i18n_text('Add user') ?></a>
</div>

<?php $alertErrors = []; require __DIR__ . '/partials/alerts.php'; ?>


<section class="kpis" aria-label="User account summary">
    <article class="kpi"><div class="i" style="background:#E6F2EF;color:#0F766E"><?= icon('users', 26) ?></div><div><b><?= $userCounts['total'] ?></b><span>Total users</span></div></article>
    <article class="kpi"><div class="i" style="background:#FDECEC;color:#DC2626"><?= icon('shield', 26) ?></div><div><b><?= $userCounts['administrators'] ?></b><span>Administrators</span></div></article>
    <article class="kpi"><div class="i" style="background:#E8EFFD;color:#2563EB"><?= icon('user', 26) ?></div><div><b><?= $userCounts['citizens'] ?></b><span>Citizens</span></div></article>
    <article class="kpi"><div class="i" style="background:#FFF1E6;color:#C2410C"><?= icon('ban', 26) ?></div><div><b><?= $userCounts['suspended'] ?></b><span>Suspended accounts</span></div></article>
</section>

<section class="panel">
    <div class="hd">
        <div><h3><?= i18n_text('All accounts') ?></h3><p class="sub" style="margin:0"><?= i18n_text(':count result(s)', ['count' => count($users)]) ?></p></div>
        <form class="filters" method="GET" action="index.php">
            <input type="hidden" name="action" value="admin_users">
            <select name="role">
                <option value="" data-i18n-key="All roles"><?= e(i18n_translate('All roles')) ?></option>
                <option value="user" data-i18n-key="User" <?= $role === 'user' ? 'selected' : '' ?>><?= e(i18n_translate('User')) ?></option>
                <option value="admin" data-i18n-key="Admin" <?= $role === 'admin' ? 'selected' : '' ?>><?= e(i18n_translate('Admin')) ?></option>
            </select>
            <select name="status">
                <option value="" data-i18n-key="All statuses"><?= e(i18n_translate('All statuses')) ?></option>
                <option value="active" data-i18n-key="Active" <?= $status === 'active' ? 'selected' : '' ?>><?= e(i18n_translate('Active')) ?></option>
                <option value="blocked" data-i18n-key="Blocked" <?= $status === 'blocked' ? 'selected' : '' ?>><?= e(i18n_translate('Blocked')) ?></option>
            </select>
            <input name="q" value="<?= e($q) ?>" placeholder="<?= e(i18n_translate('Search...')) ?>" data-i18n-placeholder="Search..." maxlength="100">
            <button class="btn btn-light" type="submit"><?= icon('filter', 16) ?> <?= i18n_text('Filter') ?></button>
            <?php if ($q !== '' || $role !== '' || $status !== ''): ?>
                <a class="btn btn-light" href="index.php?action=admin_users"><?= i18n_text('Reset') ?></a>
            <?php endif; ?>
        </form>
    </div>

    <table>
        <thead>
            <tr><th><?= i18n_text('User') ?></th><th><?= i18n_text('Email') ?></th><th><?= i18n_text('Role') ?></th><th><?= i18n_text('Status') ?></th><th><?= i18n_text('Points') ?></th><th><?= i18n_text('Created at') ?></th><th><?= i18n_text('Actions') ?></th></tr>
        </thead>
        <tbody>
        <?php foreach ($users as $u): /** @var UserModel $u */ ?>
            <tr>
                <td><div class="who"><div class="av"><?= e($u->getInitials()) ?></div><div><b><?= e($u->getFullName()) ?></b><br><small class="muted">@<?= e($u->getUsername()) ?></small></div></div></td>
                <td><?= e($u->getEmail()) ?></td>
                <td><span class="badge <?= $u->getRole() === 'admin' ? 'badge-admin' : 'badge-user' ?>"><?= i18n_enum($u->getRole()) ?></span></td>
                <td><span class="tag <?= $u->getStatus() === 'active' ? 't-green' : 't-red' ?>"><?= i18n_enum($u->getStatus()) ?></span></td>
                <td><?= $u->getPoints() ?></td>
                <td><?= e(date('d M Y', strtotime($u->getCreatedAt()) ?: time())) ?></td>
                <td>
                    <div class="acts">
                        <a href="index.php?action=admin_user_edit&amp;id=<?= $u->getId() ?>" class="icon-btn e" title="<?= e(i18n_translate('Edit')) ?>" data-i18n-title="Edit" aria-label="<?= e(i18n_translate('Edit')) ?>" data-i18n-aria-label="Edit"><?= icon('edit', 16) ?></a>
                        <?php if ($u->getId() !== $me): ?>
                            <?php $toggleKey = $u->getStatus() === 'active' ? 'Block this account?' : 'Unblock this account?'; ?>
                            <form method="POST" action="index.php?action=admin_user_toggle" class="inline"
                                  data-confirm="<?= e(i18n_translate($toggleKey)) ?>" data-i18n-confirm="<?= e($toggleKey) ?>">
                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                <input type="hidden" name="id" value="<?= $u->getId() ?>">
                                <?php $toggleTitle = $u->getStatus() === 'active' ? 'Block' : 'Unblock'; ?>
                                <button type="submit" class="icon-btn" title="<?= e(i18n_translate($toggleTitle)) ?>" data-i18n-title="<?= e($toggleTitle) ?>" aria-label="<?= e(i18n_translate($toggleTitle)) ?>" data-i18n-aria-label="<?= e($toggleTitle) ?>"><?= icon($u->getStatus() === 'active' ? 'lock' : 'unlock', 16) ?></button>
                            </form>
                            <form method="POST" action="index.php?action=admin_user_delete" class="inline"
                                  data-confirm="<?= e(i18n_translate('Delete this user permanently?')) ?>"
                                  data-i18n-confirm="Delete this user permanently?">
                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                <input type="hidden" name="id" value="<?= $u->getId() ?>">
                                <button type="submit" class="icon-btn d" title="<?= e(i18n_translate('Delete')) ?>" data-i18n-title="Delete" aria-label="<?= e(i18n_translate('Delete')) ?>" data-i18n-aria-label="Delete"><?= icon('trash', 16) ?></button>
                            </form>
                        <?php else: ?>
                            <span class="tag t-teal"><?= i18n_text('You') ?></span>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (empty($users)): ?>
            <tr><td colspan="7" class="empty"><?= i18n_text('No user matches your search.') ?></td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>
<?php
$content = ob_get_clean();
$title = 'User management';
$activePage = 'users';
require __DIR__ . '/layout_admin.php';
