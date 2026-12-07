<?php
use Core\Security;
use Core\I18n;
$locale = I18n::locale();
$t = static fn(string $text): string => I18n::text($text, $locale);
$title = $t('Notifications') . ' · Smart Living';
require dirname(__DIR__) . '/layouts/front-header.php';
?>
<main class="shell content-page notifications-page">
  <div class="sl-page-heading">
    <span class="eyebrow"><?= $t('Smart Living · Community') ?></span>
    <h1><?= $t('Notifications') ?></h1>
    <p><?= (int) $unreadCount ?> <?= $t('unread items') ?>.</p>
    <?php if ($unreadCount > 0): ?>
      <form method="post" action="<?= APP_URL ?>/index.php?route=notification/readAll">
        <input type="hidden" name="csrf_token" value="<?= Security::escape($csrf) ?>">
        <button class="btn btn-secondary" type="submit"><?= $t('Mark all as read') ?></button>
      </form>
    <?php endif; ?>
  </div>
  <section class="notification-list" aria-label="<?= Security::escape($t('Notification history')) ?>">
    <?php foreach ($notifications as $notification): ?>
      <?php
        $typeLabel = [
            'comment' => 'Comment',
            'reply' => 'Notification reply',
            'reaction' => 'Reaction',
            'moderation' => 'Moderation',
            'warning' => 'Warning',
        ][$notification['type']] ?? ucfirst($notification['type']);
        $target = !empty($notification['post_id'])
            ? APP_URL . '/index.php?route=forum/details/' . (int) $notification['post_id']
                . (!empty($notification['comment_id']) ? '#comment-' . (int) $notification['comment_id'] : '')
            : APP_URL . '/index.php?route=forum/warnings';
      ?>
      <article class="notification-card<?= $notification['read_at'] === null ? ' is-unread' : '' ?>">
        <a href="<?= Security::escape($target) ?>">
          <strong><?= $t($typeLabel) ?></strong>
          <span><?= Security::escape(I18n::notificationMessage($notification['message'], $locale)) ?></span>
          <?php if (!empty($notification['post_title'])): ?><small><?= Security::escape($notification['post_title']) ?></small><?php endif; ?>
          <time datetime="<?= Security::escape($notification['created_at']) ?>"><?= date('M j, Y H:i', strtotime($notification['created_at'])) ?></time>
        </a>
        <?php if ($notification['read_at'] === null): ?>
          <form method="post" action="<?= APP_URL ?>/index.php?route=notification/read/<?= (int) $notification['id'] ?>">
            <input type="hidden" name="csrf_token" value="<?= Security::escape($csrf) ?>">
            <input type="hidden" name="source" value="<?= Security::escape($notification['source']) ?>">
            <button type="submit" class="btn btn-small btn-secondary"><?= $t('Mark read') ?></button>
          </form>
        <?php endif; ?>
      </article>
    <?php endforeach; ?>
    <?php if (!$notifications): ?>
      <div class="empty-state compact"><h2><?= $t('No notifications yet') ?></h2><p><?= $t('Replies, reactions and account notices will appear here.') ?></p></div>
    <?php endif; ?>
  </section>
</main>
<?php require dirname(__DIR__) . '/layouts/front-footer.php'; ?>
