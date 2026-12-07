<?php
use Core\Security;
$title = 'Moderation';
require dirname(__DIR__, 2) . '/layouts/admin-header.php';
?>
<div class="page-heading">
  <div><span><?= $t('Community administration') ?></span><h1><?= $t('Moderation') ?></h1></div>
  <p><?= $t('Review account status, apply bans, and send warnings.') ?></p>
</div>

<section class="admin-panel table-panel">
  <div class="panel-heading"><h2><?= $t('User moderation') ?></h2><a href="<?= APP_URL ?>/index.php?route=admin/users"><?= $t('View all users') ?></a></div>
  <div class="table-wrap">
    <table>
      <thead><tr><th><?= $t('User') ?></th><th><?= $t('Status') ?></th><th><?= $t('Warnings') ?></th><th><?= $t('Actions') ?></th></tr></thead>
      <tbody>
      <?php foreach ($users as $account): ?>
        <?php $isBanned = !empty($account['banned_at']) && (empty($account['banned_until']) || strtotime($account['banned_until']) > time()); ?>
        <tr>
          <td><strong><?= Security::escape($account['name']) ?></strong><br><span><?= Security::escape($account['email']) ?></span></td>
          <td>
            <?= $account['status'] === 'blocked' ? $t('Blocked') : ($isBanned
              ? $t('Banned') . (empty($account['banned_until']) ? ' ' . $t('permanently') : ' ' . $t('until') . ' ' . date('Y-m-d', strtotime($account['banned_until'])))
              : $t('Active')) ?>
            <?php if ($isBanned && !empty($account['ban_reason'])): ?>
              <br><small><?= $t('Reason') ?>: <?= Security::escape($account['ban_reason']) ?></small>
            <?php endif; ?>
          </td>
          <td><?= (int) $account['warning_count'] ?></td>
          <td class="moderation-forms">
            <?php if ($account['role'] === 'user'): ?>
              <?php if ($isBanned): ?>
                <form method="post" action="<?= APP_URL ?>/index.php?route=admin/unban/<?= (int) $account['id'] ?>">
                  <input type="hidden" name="csrf_token" value="<?= Security::escape($csrf) ?>">
                  <button class="action view" type="submit"><?= $t('Unban') ?></button>
                </form>
              <?php else: ?>
                <form method="post" action="<?= APP_URL ?>/index.php?route=admin/ban/<?= (int) $account['id'] ?>" class="moderation-form">
                  <input type="hidden" name="csrf_token" value="<?= Security::escape($csrf) ?>">
                  <input name="reason" required minlength="5" maxlength="1000" placeholder="<?= Security::escape($t('Required ban reason')) ?>" aria-label="<?= Security::escape($t('Ban reason for') . ' ' . $account['name']) ?>">
                  <select name="duration" aria-label="<?= Security::escape($t('Ban duration for') . ' ' . $account['name']) ?>">
                    <option value="7">7 <?= $t('days') ?></option>
                    <option value="1">1 <?= $t('day') ?></option>
                    <option value="30">30 <?= $t('days') ?></option>
                    <option value="90">90 <?= $t('days') ?></option>
                    <option value="permanent"><?= $t('Permanent') ?></option>
                  </select>
                  <button class="action delete" type="submit"><?= $t('Ban') ?></button>
                </form>
              <?php endif; ?>
            <?php else: ?>
              <span><?= $t('Administrators cannot be banned here.') ?></span>
            <?php endif; ?>
            <form method="post" action="<?= APP_URL ?>/index.php?route=admin/warn/<?= (int) $account['id'] ?>" class="moderation-form">
              <input type="hidden" name="csrf_token" value="<?= Security::escape($csrf) ?>">
              <input name="reason" required minlength="5" maxlength="1000" placeholder="<?= Security::escape($t('Required warning reason')) ?>" aria-label="<?= Security::escape($t('Warning reason for') . ' ' . $account['name']) ?>">
              <button class="action" type="submit"><?= $t('Send warning') ?></button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$users): ?><tr><td colspan="4"><?= $t('No user accounts to moderate.') ?></td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</section>

<section class="admin-panel table-panel warning-history">
  <div class="panel-heading"><h2><?= $t('Warning history') ?></h2><span><?= $t('Most recent 50') ?></span></div>
  <div class="table-wrap">
    <table>
      <thead><tr><th><?= $t('Date') ?></th><th><?= $t('User') ?></th><th><?= $t('Reason') ?></th><th><?= $t('Sent by') ?></th></tr></thead>
      <tbody>
      <?php foreach ($warningHistory as $warning): ?>
        <tr>
          <td><?= date('Y-m-d H:i', strtotime($warning['created_at'])) ?></td>
          <td><?= Security::escape($warning['user_name']) ?><br><span><?= Security::escape($warning['user_email']) ?></span></td>
          <td class="content-cell"><?= nl2br(Security::escape($warning['reason'])) ?></td>
          <td><?= Security::escape($warning['admin_name'] ?? $t('Former administrator')) ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$warningHistory): ?><tr><td colspan="4"><?= $t('No warnings have been sent.') ?></td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</section>
<?php require dirname(__DIR__, 2) . '/layouts/admin-footer.php'; ?>
