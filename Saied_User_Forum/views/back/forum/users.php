<?php
use Core\Security;
$title = 'Manage Users';
require dirname(__DIR__, 2) . '/layouts/admin-header.php';
?>
<div class="page-heading"><div><span><?= $t('Smart Living · User module') ?></span><h1><?= $t('Manage Users') ?></h1></div><a class="btn btn-primary" href="<?= APP_URL ?>/index.php?route=user/create">+ <?= $t('Add user') ?></a></div>
<section class="admin-panel table-panel">
  <form class="sl-search-form" method="get" action="<?= APP_URL ?>/index.php">
    <input type="hidden" name="route" value="admin/users">
    <label for="search-users"><?= $t('Search users') ?></label>
    <input id="search-users" name="q" placeholder="<?= Security::escape($t('Name, username or email')) ?>" value="<?= Security::escape((string) ($search ?? '')) ?>">
    <label for="filter-role"><?= $t('Role') ?></label>
    <select id="filter-role" name="role"><option value=""><?= $t('All roles') ?></option><option value="user" <?= ($role ?? '') === 'user' ? 'selected' : '' ?>><?= $t('User') ?></option><option value="admin" <?= ($role ?? '') === 'admin' ? 'selected' : '' ?>><?= $t('Admin') ?></option></select>
    <label for="filter-status"><?= $t('Status') ?></label>
    <select id="filter-status" name="status"><option value=""><?= $t('All statuses') ?></option><option value="active" <?= ($status ?? '') === 'active' ? 'selected' : '' ?>><?= $t('Active') ?></option><option value="blocked" <?= ($status ?? '') === 'blocked' ? 'selected' : '' ?>><?= $t('Blocked') ?></option></select>
    <button class="action" type="submit"><?= $t('Filter') ?></button>
    <?php if (($search ?? '') !== '' || ($role ?? '') !== '' || ($status ?? '') !== ''): ?><a class="action" href="<?= APP_URL ?>/index.php?route=admin/users"><?= $t('Reset') ?></a><?php endif; ?>
  </form>
  <div class="table-wrap"><table><thead><tr><th><?= $t('User') ?></th><th><?= $t('Role') ?></th><th><?= $t('Status') ?></th><th><?= $t('Points') ?></th><th><?= $t('Joined') ?></th><th><?= $t('Warnings') ?></th><th><?= $t('Actions') ?></th></tr></thead><tbody>
  <?php foreach ($users as $account): ?>
    <?php $isBanned = !empty($account['banned_at']) && (empty($account['banned_until']) || strtotime($account['banned_until']) > time()); ?>
    <tr>
      <td><strong><?= Security::escape($account['name']) ?></strong><br><span>@<?= Security::escape($account['username']) ?></span><br><span><?= Security::escape($account['email']) ?></span></td>
      <td><?= Security::escape($t(ucfirst($account['role']))) ?></td>
      <td><span class="badge <?= ($isBanned || $account['status'] === 'blocked') ? 'hidden' : 'published' ?>"><?= $account['status'] === 'blocked' ? $t('Blocked') : ($isBanned ? $t('Banned') : $t('Active')) ?></span><?php if ($isBanned && $account['status'] === 'blocked'): ?><small><?= $t('Also banned') ?></small><?php endif; ?></td>
      <td><?= (int) $account['points'] ?></td>
      <td><?= date('Y-m-d', strtotime($account['created_at'])) ?></td>
      <td><?= (int) $account['warning_count'] ?></td>
      <td class="sl-actions">
        <a class="action view" href="<?= APP_URL ?>/index.php?route=user/edit/<?= (int) $account['id'] ?>"><?= $t('Edit') ?></a>
        <?php if ((int) $account['id'] !== (int) $user['id']): ?>
          <form method="post" action="<?= APP_URL ?>/index.php?route=user/toggleStatus/<?= (int) $account['id'] ?>"><input type="hidden" name="csrf_token" value="<?= Security::escape($csrf) ?>"><button class="action" type="submit"><?= $account['status'] === 'blocked' ? $t('Unblock') : $t('Block') ?></button></form>
        <?php endif; ?>
        <?php if ((int) $account['id'] !== (int) $user['id']): ?>
          <form method="post" action="<?= APP_URL ?>/index.php?route=user/delete/<?= (int) $account['id'] ?>" data-confirm="<?= Security::escape($t('Delete this user and ALL their posts and comments permanently?')) ?>"><input type="hidden" name="csrf_token" value="<?= Security::escape($csrf) ?>"><button class="action delete" type="submit"><?= $t('Delete') ?></button></form>
        <?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$users): ?><tr><td colspan="7"><?= $t('No matching users.') ?></td></tr><?php endif; ?>
  </tbody></table></div>
  <p class="sl-help"><?= $t('Temporary/permanent bans and warnings are managed from') ?> <a href="<?= APP_URL ?>/index.php?route=admin/moderation"><?= $t('Moderation') ?></a>. <?= $t('Deleting a user also deletes their related posts/comments.') ?></p>
</section>
<?php require dirname(__DIR__, 2) . '/layouts/admin-footer.php'; ?>
