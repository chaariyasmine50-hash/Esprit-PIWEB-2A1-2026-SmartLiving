<?php
use Core\Security;
use Core\I18n;
$locale = I18n::locale();
$t = static fn(string $text): string => I18n::text($text, $locale);
$title = $t('Dashboard');
require dirname(__DIR__, 2) . '/layouts/admin-header.php';
?>
<div class="page-heading"><div><span>Smart Living · <?= $t('Administration') ?></span><h1><?= $t('Community & User Dashboard') ?></h1></div><a class="btn btn-primary" href="<?= APP_URL ?>/index.php?route=admin/createPost"><?= $t('Create Post') ?></a></div>
<section class="admin-stats">
  <article><span class="stat-symbol teal">U</span><div><span><?= $t('Registered Users') ?></span><strong><?= (int)$stats['total_users'] ?></strong></div></article>
  <article><span class="stat-symbol green">A</span><div><span><?= $t('Active Accounts') ?></span><strong><?= (int)$stats['active_accounts'] ?></strong></div></article>
  <article><span class="stat-symbol navy">B</span><div><span><?= $t('Blocked Accounts') ?></span><strong><?= (int)$stats['blocked_users'] ?></strong></div></article>
  <article><span class="stat-symbol blue">R</span><div><span><?= $t('Users / Admins') ?></span><strong><?= (int)$stats['total_regular_users'] ?> / <?= (int)$stats['total_admins'] ?></strong></div></article>
  <article><span class="stat-symbol blue">●</span><div><span><?= $t('Active (30 days)') ?></span><strong><?= (int)$stats['active_users'] ?></strong></div></article>
  <article><span class="stat-symbol navy">⛔</span><div><span><?= $t('Banned Users') ?></span><strong><?= (int)$stats['banned_users'] ?></strong></div></article>
  <article><span class="stat-symbol green">P</span><div><span><?= $t('Total Posts') ?></span><strong><?= (int)$stats['total_posts'] ?></strong></div></article>
  <article><span class="stat-symbol blue">C</span><div><span><?= $t('Total Comments') ?></span><strong><?= (int)$stats['total_comments'] ?></strong></div></article>
  <article><span class="stat-symbol teal">👍</span><div><span><?= $t('Likes / Dislikes') ?></span><strong><?= (int)$stats['total_likes'] ?> / <?= (int)$stats['total_dislikes'] ?></strong></div></article>
  <article><span class="stat-symbol blue">↗</span><div><span><?= $t('Total Reactions') ?></span><strong><?= (int) $stats['total_reactions'] ?></strong></div></article>
  <article><span class="stat-symbol navy">⚑</span><div><span><?= $t('Open Reports') ?></span><strong><?= (int) $stats['open_reports'] ?></strong></div></article>
</section>
<section class="admin-grid dashboard-charts">
  <?php foreach ([
    ['title' => 'User growth · last 12 months', 'series' => $charts['userGrowth'], 'keys' => 'users', 'labels' => 'Users'],
    ['title' => 'Forum activity · last 12 months', 'series' => $charts['forumActivity'], 'keys' => 'posts,comments,reactions', 'labels' => 'Posts,Comments,Reactions'],
    ['title' => 'Moderation activity · last 12 months', 'series' => $charts['moderation'], 'keys' => 'reports,warnings', 'labels' => 'Reports,Warnings'],
  ] as $chart): ?>
    <article class="admin-panel chart-panel">
      <div class="panel-heading"><h2><?= Security::escape($t($chart['title'])) ?></h2></div>
      <div class="chart-legend"><?php foreach (explode(',', $chart['keys']) as $index => $key): ?><span class="legend-<?= Security::escape($key) ?>"><?= Security::escape($t(explode(',', $chart['labels'])[$index])) ?></span><?php endforeach; ?></div>
      <canvas data-dashboard-chart data-series="<?= Security::escape(json_encode($chart['series'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP)) ?>" data-keys="<?= Security::escape($chart['keys']) ?>" data-labels="<?= Security::escape(implode(',', array_map($t, explode(',', $chart['labels'])))) ?>" role="img" aria-label="<?= Security::escape($t($chart['title'])) ?>"></canvas>
      <span class="sr-only"><?= Security::escape(implode(', ', array_map(
          static function (array $row) use ($t, $chart): string {
              $keys = explode(',', $chart['keys']);
              $labels = array_map($t, explode(',', $chart['labels']));
              $values = [];
              foreach ($keys as $index => $key) {
                  $values[] = $labels[$index] . ' ' . $row[$key];
              }
              return $row['label'] . ': ' . implode(', ', $values);
          },
          $chart['series']
      ))) ?></span>
    </article>
  <?php endforeach; ?>
  <article class="admin-panel table-panel popular-discussions">
    <div class="panel-heading"><h2><?= $t('Popular Discussions') ?></h2><a href="<?= APP_URL ?>/index.php?route=admin/posts"><?= $t('Manage posts') ?></a></div>
    <div class="table-wrap"><table><thead><tr><th><?= $t('Discussion') ?></th><th><?= $t('Author') ?></th><th><?= $t('Comments') ?></th><th><?= $t('Likes') ?></th></tr></thead><tbody>
      <?php foreach ($charts['popularDiscussions'] as $discussion): ?>
        <tr><td><a href="<?= APP_URL ?>/index.php?route=forum/details/<?= (int) $discussion['id'] ?>"><?= Security::escape($discussion['title']) ?></a></td><td><?= Security::escape($discussion['author_name']) ?></td><td><?= (int) $discussion['comments'] ?></td><td><?= (int) $discussion['likes'] ?></td></tr>
      <?php endforeach; ?>
      <?php if (!$charts['popularDiscussions']): ?><tr><td colspan="4"><?= $t('No published discussions yet.') ?></td></tr><?php endif; ?>
    </tbody></table></div>
  </article>
</section>
<section class="admin-panel table-panel">
  <div class="panel-heading"><h2><?= $t('Recent Registrations') ?></h2><a href="<?= APP_URL ?>/index.php?route=admin/users"><?= $t('Manage users') ?></a></div>
  <div class="table-wrap"><table><thead><tr><th><?= $t('User') ?></th><th><?= $t('Role') ?></th><th><?= $t('Status') ?></th><th><?= $t('Points') ?></th><th><?= $t('Joined') ?></th></tr></thead><tbody>
  <?php foreach ($recentUsers as $account): ?>
    <tr>
      <td><strong><?= Security::escape($account['name']) ?></strong><br><span>@<?= Security::escape($account['username']) ?></span></td>
      <td><?= Security::escape($t(ucfirst($account['role']))) ?></td>
      <td><?= Security::escape($t(ucfirst($account['status']))) ?></td>
      <td><?= (int) $account['points'] ?></td>
      <td><?= date('Y-m-d', strtotime($account['created_at'])) ?></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$recentUsers): ?><tr><td colspan="5"><?= $t('No users have registered yet.') ?></td></tr><?php endif; ?>
  </tbody></table></div>
</section>
<section class="admin-grid">
  <article class="admin-panel"><div class="panel-heading"><h2><?= $t('Recent Posts') ?></h2><a href="<?= APP_URL ?>/index.php?route=admin/posts"><?= $t('View all') ?></a></div>
    <div class="mini-list"><?php foreach ($recentPosts as $post): ?><div><div><strong><?= Security::escape($post['title']) ?></strong><span><?= Security::escape($post['author_name']) ?> · <?= date('Y-m-d', strtotime($post['created_at'])) ?></span></div><span class="badge <?= Security::escape($post['status']) ?>"><?= Security::escape($t(ucfirst($post['status']))) ?></span></div><?php endforeach; ?></div>
  </article>
  <article class="admin-panel"><div class="panel-heading"><h2><?= $t('Recent Comments') ?></h2><a href="<?= APP_URL ?>/index.php?route=admin/comments"><?= $t('View all') ?></a></div>
    <div class="mini-list"><?php foreach ($recentComments as $comment): ?><div><div><strong><?= Security::escape(mb_substr($comment['content'],0,55)) ?></strong><span><?= Security::escape($comment['post_title']) ?></span></div><span class="badge <?= Security::escape($comment['status']) ?>"><?= Security::escape($t(ucfirst($comment['status']))) ?></span></div><?php endforeach; ?></div>
  </article>
</section>
<section class="admin-panel table-panel dashboard-users">
  <div class="panel-heading"><h2><?= $t('User Management') ?></h2><a href="<?= APP_URL ?>/index.php?route=admin/users"><?= $t('View all users') ?></a></div>
  <div class="table-wrap"><table><thead><tr><th><?= $t('User') ?></th><th><?= $t('Role') ?></th><th><?= $t('Last active') ?></th><th><?= $t('Warnings') ?></th><th><?= $t('Ban status') ?></th><th><?= $t('Moderation actions') ?></th></tr></thead><tbody>
  <?php foreach (array_slice($users, 0, 20) as $account): ?>
    <?php $isBanned = !empty($account['banned_at']) && (empty($account['banned_until']) || strtotime($account['banned_until']) > time()); ?>
    <tr>
      <td><strong><?= Security::escape($account['name']) ?></strong><br><span><?= Security::escape($account['email']) ?></span></td>
      <td><?= Security::escape($t(ucfirst($account['role']))) ?></td>
      <td><?= $account['last_login_at'] ? date('Y-m-d', strtotime($account['last_login_at'])) : $t('Never') ?></td>
      <td><?= (int)$account['warning_count'] ?></td>
      <td><?= $account['status'] === 'blocked' ? $t('Blocked') : ($isBanned ? $t('Banned') . (empty($account['banned_until']) ? ' ' . $t('permanently') : ' ' . $t('until') . ' ' . date('Y-m-d', strtotime($account['banned_until']))) : $t('Active')) ?></td>
      <td class="moderation-forms">
        <?php if ($account['role'] === 'user'): ?>
          <?php if ($isBanned): ?>
            <form method="post" action="<?= APP_URL ?>/index.php?route=admin/unban/<?= (int)$account['id'] ?>"><input type="hidden" name="csrf_token" value="<?= Security::escape($csrf) ?>"><button class="action view" type="submit"><?= $t('Unban') ?></button></form>
          <?php else: ?>
            <form method="post" action="<?= APP_URL ?>/index.php?route=admin/ban/<?= (int)$account['id'] ?>" class="moderation-form">
              <input type="hidden" name="csrf_token" value="<?= Security::escape($csrf) ?>">
              <input name="reason" required minlength="5" maxlength="1000" placeholder="<?= Security::escape($t('Ban reason')) ?>" aria-label="<?= Security::escape($t('Ban reason for') . ' ' . $account['name']) ?>">
              <select name="duration" aria-label="<?= Security::escape($t('Ban duration')) ?>"><option value="7">7 <?= $t('days') ?></option><option value="1">1 <?= $t('day') ?></option><option value="30">30 <?= $t('days') ?></option><option value="90">90 <?= $t('days') ?></option><option value="permanent"><?= $t('Permanent') ?></option></select>
              <button class="action delete" type="submit"><?= $t('Ban') ?></button>
            </form>
          <?php endif; ?>
        <?php endif; ?>
        <form method="post" action="<?= APP_URL ?>/index.php?route=admin/warn/<?= (int)$account['id'] ?>" class="moderation-form">
          <input type="hidden" name="csrf_token" value="<?= Security::escape($csrf) ?>">
          <input name="reason" required minlength="5" maxlength="1000" placeholder="<?= Security::escape($t('Warning reason')) ?>" aria-label="<?= Security::escape($t('Warning reason for') . ' ' . $account['name']) ?>">
          <button class="action" type="submit"><?= $t('Warn') ?></button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody></table></div>
</section>
<section class="admin-panel table-panel warning-history">
  <div class="panel-heading"><h2><?= $t('Warning History') ?></h2><span><?= $t('Most recent 20') ?></span></div>
  <div class="table-wrap"><table><thead><tr><th><?= $t('Date') ?></th><th><?= $t('User') ?></th><th><?= $t('Reason') ?></th><th><?= $t('Sent by') ?></th></tr></thead><tbody>
  <?php foreach ($warningHistory as $warning): ?><tr><td><?= date('Y-m-d H:i', strtotime($warning['created_at'])) ?></td><td><?= Security::escape($warning['user_name']) ?><br><span><?= Security::escape($warning['user_email']) ?></span></td><td class="content-cell"><?= Security::escape($warning['reason']) ?></td><td><?= Security::escape($warning['admin_name'] ?? $t('Former administrator')) ?></td></tr><?php endforeach; ?>
  <?php if (!$warningHistory): ?><tr><td colspan="4"><?= $t('No warnings have been sent.') ?></td></tr><?php endif; ?>
  </tbody></table></div>
</section>
<script src="<?= APP_URL ?>/public/js/admin-dashboard.js" defer></script>
<?php require dirname(__DIR__, 2) . '/layouts/admin-footer.php'; ?>
