<?php

require_once __DIR__ . '/partials/helpers.php';
ob_start();

$me = (int) ($_SESSION['user_id'] ?? 0);
$hasFilters = $q !== '' || $role !== '' || $status !== '';
$roleLabels = ['user' => 'Citizen', 'admin' => 'Administrator'];
?>
<section class="ph">
    <div>
        <p class="crumb">Smart city administration</p>
        <h1>User management</h1>
        <p>Monitor accounts, manage access, and keep your community organized.</p>
    </div>
    <a href="index.php?action=admin_user_create" class="btn btn-primary"><?= icon('plus', 18) ?> Add user</a>
</section>

<?php $alertErrors = []; require __DIR__ . '/partials/alerts.php'; ?>


<section class="kpis" aria-label="User account summary">
    <article class="kpi"><div class="i" style="background:#E6F2EF;color:#0F766E"><?= icon('users', 26) ?></div><div><b><?= $userCounts['total'] ?></b><span>Total users</span></div></article>
    <article class="kpi"><div class="i" style="background:#FDECEC;color:#DC2626"><?= icon('shield', 26) ?></div><div><b><?= $userCounts['administrators'] ?></b><span>Administrators</span></div></article>
    <article class="kpi"><div class="i" style="background:#E8EFFD;color:#2563EB"><?= icon('user', 26) ?></div><div><b><?= $userCounts['citizens'] ?></b><span>Citizens</span></div></article>
    <article class="kpi"><div class="i" style="background:#FFF1E6;color:#C2410C"><?= icon('ban', 26) ?></div><div><b><?= $userCounts['suspended'] ?></b><span>Suspended accounts</span></div></article>
</section>

<section class="panel">
    <div class="hd">
        <div>
            <h3>All users</h3>
            <p class="sub" style="margin:0">Search accounts and update their access level.</p>
        </div>

       
        <form class="filters" method="GET" action="index.php" role="search">
            <input type="hidden" name="action" value="admin_users">
            <label class="sr-only" for="user-search">Search by name, username or email</label>
            <input id="user-search" name="q" type="search" maxlength="100" placeholder="Search name or email" value="<?= e($q) ?>">

            <label class="sr-only" for="role-filter">Filter users by role</label>
            <select id="role-filter" name="role">
                <option value="">All roles</option>
                <option value="admin" <?= $role === 'admin' ? 'selected' : '' ?>>Administrators</option>
                <option value="user" <?= $role === 'user' ? 'selected' : '' ?>>Citizens</option>
            </select>

            <label class="sr-only" for="status-filter">Filter users by status</label>
            <select id="status-filter" name="status">
                <option value="">All statuses</option>
                <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Active</option>
                <option value="suspended" <?= $status === 'suspended' ? 'selected' : '' ?>>Suspended</option>
            </select>

            <button class="btn btn-light" type="submit"><?= icon('filter', 16) ?> Apply</button>
            <?php if ($hasFilters): ?>
                <a class="btn btn-light" href="index.php?action=admin_users">Clear</a>
            <?php endif; ?>
        </form>
    </div>

    <div class="table-wrap">
        <table class="users-table">
            <thead>
            <tr>
                <th scope="col">ID</th>
                <th scope="col">User</th>
                <th scope="col">Email address</th>
                <th scope="col">Role</th>
                <th scope="col">Status</th>
                <th scope="col">Registration date</th>
                <th scope="col">Actions</th>
            </tr>
            </thead>
            <tbody>
            <?php if (empty($users)): ?>
                <tr>
                    <td class="empty" colspan="7">
                        <strong><?= $hasFilters ? 'No matching users' : 'No users yet' ?></strong><br>
                        <span><?= $hasFilters ? 'Try another search or clear the selected filters.' : 'Create the first account to get your community started.' ?></span>
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($users as $u): /** @var UserModel $u */ ?>
                    <?php
                    $isMe       = $u->getId() === $me;
                    $isActive   = $u->getStatus() === 'active';
                    $lastAdmin  = $u->getRole() === 'admin' && $userCounts['administrators'] <= 1;
                    ?>
                    <tr class="<?= $isActive ? '' : 'row-suspended' ?>">
                        <td class="user-id">#<?= $u->getId() ?></td>
                        <td>
                            <div class="who">
                                <div class="av"><?= e($u->getInitials()) ?></div>
                                <div><b><?= e($u->getFullName()) ?></b><br><small class="muted">@<?= e($u->getUsername()) ?></small></div>
                            </div>
                        </td>
                        <td><?= e($u->getEmail()) ?></td>

                      
                        <td>
                            <?php if ($isMe): ?>
                                <span class="badge badge-admin"><?= e($roleLabels[$u->getRole()] ?? $u->getRole()) ?></span>
                                <span class="tag t-teal">You</span>
                            <?php else: ?>
                                <form class="role-form" method="POST" action="index.php?action=admin_user_role">
                                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                    <input type="hidden" name="id" value="<?= $u->getId() ?>">
                                    <label class="sr-only" for="role-<?= $u->getId() ?>">Role for <?= e($u->getFullName()) ?></label>
                                    <select id="role-<?= $u->getId() ?>" name="role" <?= $lastAdmin ? 'disabled title="The last administrator must keep the admin role"' : '' ?>>
                                        <option value="user" <?= $u->getRole() === 'user' ? 'selected' : '' ?>>Citizen</option>
                                        <option value="admin" <?= $u->getRole() === 'admin' ? 'selected' : '' ?>>Administrator</option>
                                    </select>
                                    <?php if (!$lastAdmin): ?>
                                        <button class="role-save" type="submit">Save</button>
                                    <?php endif; ?>
                                </form>
                            <?php endif; ?>
                        </td>

                        <!-- ===== Account status ===== -->
                        <td>
                            <span class="status-badge status-<?= e($u->getStatus()) ?>"><?= e(ucfirst($u->getStatus())) ?></span>
                        </td>

                        <td class="nowrap"><?= e(date('M j, Y', strtotime($u->getCreatedAt()) ?: time())) ?></td>

                     
                        <td>
                            <div class="acts">
                                <a href="index.php?action=admin_user_edit&amp;id=<?= $u->getId() ?>" class="icon-btn e" title="Edit"><?= icon('edit', 16) ?></a>

                                <?php if (!$isMe): ?>
                                    <form method="POST" action="index.php?action=admin_user_status" class="inline"
                                          <?= $isActive ? 'data-confirm="Suspend ' . e($u->getFullName()) . '? They will lose access."' : '' ?>>
                                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                        <input type="hidden" name="id" value="<?= $u->getId() ?>">
                                        <input type="hidden" name="status" value="<?= $isActive ? 'suspended' : 'active' ?>">
                                        <button type="submit" class="text-btn <?= $isActive ? 'danger' : 'ok' ?>">
                                            <?= $isActive ? 'Suspend' : 'Reactivate' ?>
                                        </button>
                                    </form>

                                    <?php if ($lastAdmin): ?>
                                        <span class="icon-btn disabled" title="The last administrator account cannot be deleted"><?= icon('trash', 16) ?></span>
                                    <?php else: ?>
                                        <form method="POST" action="index.php?action=admin_user_delete" class="inline"
                                              data-confirm="Delete <?= e($u->getFullName()) ?>'s account? This cannot be undone.">
                                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                            <input type="hidden" name="id" value="<?= $u->getId() ?>">
                                            <button type="submit" class="icon-btn d" title="Delete"><?= icon('trash', 16) ?></button>
                                        </form>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

    <p class="table-summary">Showing <?= count($users) ?> of <?= $userCounts['total'] ?> total users</p>
</section>
<?php
$content = ob_get_clean();
$title = 'User management';
$activePage = 'users';
require __DIR__ . '/layout_admin.php';
