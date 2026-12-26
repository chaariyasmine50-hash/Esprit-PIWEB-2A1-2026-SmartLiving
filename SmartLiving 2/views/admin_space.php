<?php

require_once __DIR__ . '/partials/helpers.php';
ob_start();
$pct = fn(int $n) => $totalUsers > 0 ? round($n * 100 / $totalUsers) : 0;
?>
<div class="ph">
    <div><p class="crumb">Admin / Dashboard</p><h1>Dashboard</h1><p>Overview of the Smart Living accounts.</p></div>
    <a href="index.php?action=admin_user_create" class="btn btn-primary"><?= icon('plus', 18) ?> Add user</a>
</div>

<?php $alertErrors = []; require __DIR__ . '/partials/alerts.php'; ?>

<div class="kpis">
    <div class="kpi"><div class="i" style="background:#E6F2EF;color:#0F766E"><?= icon('users', 26) ?></div><div><b><?= $totalUsers ?></b><span>Total accounts</span></div></div>
    <div class="kpi"><div class="i" style="background:#E8EFFD;color:#2563EB"><?= icon('user', 26) ?></div><div><b><?= $totalRegular ?></b><span>Regular users (citizens)</span></div></div>
    <div class="kpi"><div class="i" style="background:#FDECEC;color:#DC2626"><?= icon('shield', 26) ?></div><div><b><?= $totalAdmins ?></b><span>Administrators</span></div></div>
    <div class="kpi"><div class="i" style="background:#FFF1E6;color:#C2410C"><?= icon('ban', 26) ?></div><div><b><?= $totalSuspended ?></b><span>Suspended accounts</span></div></div>
</div>

<div class="panel modules-overview">
    <h3>Modules</h3>
    <p class="sub">What is waiting for the municipality in each module</p>
    <div class="mod-grid">
        <?php foreach ([
            ['admin_incidents', 'alert', '#2563EB', 'Urban reporting', $moduleStats['incidents'], 'new reports'],
            ['admin_events', 'calendar', '#16A34A', 'Green events', $moduleStats['events'], 'upcoming events'],
            ['admin_forum', 'chat', '#7C3AED', 'Forum', $moduleStats['posts'], 'posts this week'],
            ['admin_packs', 'gift', '#B45309', 'Green rewards', $moduleStats['packs'], 'reward packs'],
            ['admin_complaints', 'flag', '#DC2626', 'Complaints', $moduleStats['complaints'], 'waiting for an answer'],
            ['admin_campaigns', 'heart', '#DB2777', 'Donations', $moduleStats['campaigns'], 'open campaigns'],
        ] as [$route, $ic, $color, $name, $count, $label]): ?>
            <a class="mod" href="index.php?action=<?= $route ?>" style="--c:<?= $color ?>">
                <span class="mi"><?= icon($ic, 22) ?></span>
                <span><b><?= e($name) ?></b><small><?= (int) $count ?> <?= e($label) ?></small></span>
            </a>
        <?php endforeach; ?>
    </div>
</div>

<div class="grid2">
    <div class="panel">
        <div class="hd">
            <div><h3>All users</h3><p class="sub" style="margin:0">Every account registered on the platform</p></div>
            <a href="index.php?action=admin_users" class="btn btn-light">Manage users</a>
        </div>
        <table>
            <thead>
                <tr><th>ID</th><th>User</th><th>Email</th><th>Role</th><th>Status</th><th>Created at</th></tr>
            </thead>
            <tbody>
            <?php foreach ($allUsers as $u): /** @var UserModel $u */ ?>
                <tr>
                    <td><?= $u->getId() ?></td>
                    <td><div class="who"><div class="av"><?= e($u->getInitials()) ?></div><div><b><?= e($u->getFullName()) ?></b><br><small class="muted">@<?= e($u->getUsername()) ?></small></div></div></td>
                    <td><?= e($u->getEmail()) ?></td>
                    <td><span class="badge <?= $u->getRole() === 'admin' ? 'badge-admin' : 'badge-user' ?>"><?= e($u->getRole()) ?></span></td>
                    <td><span class="tag <?= $u->getStatus() === 'active' ? 't-green' : 't-red' ?>"><?= e($u->getStatus()) ?></span></td>
                    <td><?= e(date('d M Y', strtotime($u->getCreatedAt()) ?: time())) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($allUsers)): ?>
                <tr><td colspan="6" class="empty">No users yet.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="panel">
        <h3>Accounts by role</h3>
        <p class="sub">Distribution of roles and statuses</p>
        <div class="mini">
            <div><div class="r"><span>Citizens (user)</span><b><?= $totalRegular ?></b></div><div class="progress"><i style="width:<?= $pct($totalRegular) ?>%;background:#2563EB"></i></div></div>
            <div><div class="r"><span>Administrators</span><b><?= $totalAdmins ?></b></div><div class="progress"><i style="width:<?= $pct($totalAdmins) ?>%;background:#DC2626"></i></div></div>
            <div><div class="r"><span>Active accounts</span><b><?= $totalUsers - $totalSuspended ?></b></div><div class="progress"><i style="width:<?= $pct($totalUsers - $totalSuspended) ?>%;background:#16A34A"></i></div></div>
            <div><div class="r"><span>Suspended accounts</span><b><?= $totalSuspended ?></b></div><div class="progress"><i style="width:<?= $pct($totalSuspended) ?>%;background:#EA580C"></i></div></div>
        </div>

        <h3 style="margin-top:26px">Latest sign-ups</h3>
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
