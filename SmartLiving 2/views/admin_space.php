<?php
/**
 * views/admin_space.php
 * Backoffice dashboard - visually distinct from the frontoffice.
 * Expects: $user (UserModel), $allUsers (UserModel[]), $latestUsers (UserModel[]),
 *          $totalUsers, $totalAdmins, $totalRegular, $totalBlocked (int), $flash (?array)
 */
require_once __DIR__ . '/partials/helpers.php';
ob_start();
$pct = fn(int $n) => $totalUsers > 0 ? round($n * 100 / $totalUsers) : 0;
?>
<div class="ph">
    <div><p class="crumb"><?= i18n_text('Admin / Dashboard') ?></p><h1><?= i18n_text('Dashboard') ?></h1><p><?= i18n_text('Overview of the Smart Living accounts.') ?></p></div>
    <a href="index.php?action=admin_user_create" class="btn btn-primary"><?= icon('plus', 18) ?> <?= i18n_text('Add user') ?></a>
</div>

<?php $alertErrors = []; require __DIR__ . '/partials/alerts.php'; ?>

<div class="kpis">
    <div class="kpi"><div class="i" style="background:#E6F2EF;color:#0F766E"><?= icon('users', 26) ?></div><div><b><?= $totalUsers ?></b><span><?= i18n_text('Total accounts') ?></span></div></div>
    <div class="kpi"><div class="i" style="background:#E8EFFD;color:#2563EB"><?= icon('user', 26) ?></div><div><b><?= $totalRegular ?></b><span><?= i18n_text('Regular users (citizens)') ?></span></div></div>
    <div class="kpi"><div class="i" style="background:#FDECEC;color:#DC2626"><?= icon('shield', 26) ?></div><div><b><?= $totalAdmins ?></b><span><?= i18n_text('Administrators') ?></span></div></div>
    <div class="kpi"><div class="i" style="background:#FFF1E6;color:#C2410C"><?= icon('ban', 26) ?></div><div><b><?= $totalBlocked ?></b><span><?= i18n_text('Blocked accounts') ?></span></div></div>
</div>

<div class="grid2">
    <div class="panel">
        <div class="hd">
            <div><h3><?= i18n_text('All users') ?></h3><p class="sub" style="margin:0"><?= i18n_text('Every account registered on the platform') ?></p></div>
            <a href="index.php?action=admin_users" class="btn btn-light"><?= i18n_text('Manage users') ?></a>
        </div>
        <table>
            <thead>
                <tr><th><?= i18n_text('ID') ?></th><th><?= i18n_text('User') ?></th><th><?= i18n_text('Email') ?></th><th><?= i18n_text('Role') ?></th><th><?= i18n_text('Status') ?></th><th><?= i18n_text('Created at') ?></th></tr>
            </thead>
            <tbody>
            <?php foreach ($allUsers as $u): /** @var UserModel $u */ ?>
                <tr>
                    <td><?= $u->getId() ?></td>
                    <td><div class="who"><div class="av"><?= e($u->getInitials()) ?></div><div><b><?= e($u->getFullName()) ?></b><br><small class="muted">@<?= e($u->getUsername()) ?></small></div></div></td>
                    <td><?= e($u->getEmail()) ?></td>
                    <td><span class="badge <?= $u->getRole() === 'admin' ? 'badge-admin' : 'badge-user' ?>"><?= i18n_enum($u->getRole()) ?></span></td>
                    <td><span class="tag <?= $u->getStatus() === 'active' ? 't-green' : 't-red' ?>"><?= i18n_enum($u->getStatus()) ?></span></td>
                    <td><?= e(date('d M Y', strtotime($u->getCreatedAt()) ?: time())) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($allUsers)): ?>
                <tr><td colspan="6" class="empty"><?= i18n_text('No users yet.') ?></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="panel">
        <h3><?= i18n_text('Accounts by role') ?></h3>
        <p class="sub"><?= i18n_text('Distribution of roles and statuses') ?></p>
        <div class="mini">
            <div><div class="r"><span><?= i18n_text('Citizens (user)') ?></span><b><?= $totalRegular ?></b></div><div class="progress"><i style="width:<?= $pct($totalRegular) ?>%;background:#2563EB"></i></div></div>
            <div><div class="r"><span><?= i18n_text('Administrators') ?></span><b><?= $totalAdmins ?></b></div><div class="progress"><i style="width:<?= $pct($totalAdmins) ?>%;background:#DC2626"></i></div></div>
            <div><div class="r"><span><?= i18n_text('Active accounts') ?></span><b><?= $totalUsers - $totalBlocked ?></b></div><div class="progress"><i style="width:<?= $pct($totalUsers - $totalBlocked) ?>%;background:#16A34A"></i></div></div>
            <div><div class="r"><span><?= i18n_text('Blocked accounts') ?></span><b><?= $totalBlocked ?></b></div><div class="progress"><i style="width:<?= $pct($totalBlocked) ?>%;background:#EA580C"></i></div></div>
        </div>

        <h3 style="margin-top:26px"><?= i18n_text('Latest sign-ups') ?></h3>
        <div class="latest">
            <?php foreach ($latestUsers as $u): ?>
                <div class="who"><div class="av"><?= e($u->getInitials()) ?></div><div><b><?= e($u->getFullName()) ?></b><br><small class="muted"><?= e(date('d M Y', strtotime($u->getCreatedAt()) ?: time())) ?></small></div></div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
<?php
$content = ob_get_clean();
$title = 'Dashboard';
$activePage = 'dashboard';
require __DIR__ . '/layout_admin.php';
