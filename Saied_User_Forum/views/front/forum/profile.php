<?php
use Core\Security;
use Core\I18n;
$locale = I18n::locale();
$t = static fn(string $text): string => I18n::text($text, $locale);
$title = $profile['name'] . ' · ' . $t('Profile');
require dirname(__DIR__, 2) . '/layouts/front-header.php';
?>
<main class="shell content-page profile-page">
  <section class="profile-card<?= !empty($profile['cover_image_path']) ? ' has-cover' : '' ?>">
    <?php if (!empty($profile['cover_image_path'])): ?><img class="profile-cover-image" src="<?= APP_URL ?>/public/<?= Security::escape($profile['cover_image_path']) ?>" alt=""><?php endif; ?>
    <span class="avatar profile-avatar"><?php if (!empty($profile['profile_image_path'])): ?><img src="<?= APP_URL ?>/public/<?= Security::escape($profile['profile_image_path']) ?>" alt="<?= Security::escape($profile['name']) ?> <?= Security::escape($t('Profile picture')) ?>"><?php else: ?><?= Security::escape(mb_substr($profile['name'], 0, 1)) ?><?php endif; ?></span>
    <div>
      <span class="eyebrow"><?= $profile['role'] === 'admin' ? $t('Forum administrator') : $t('Community member') ?></span>
      <h1><?= Security::escape($profile['name']) ?></h1>
      <p><?= $t('Member since') ?> <?= date('Y-m', strtotime($profile['created_at'])) ?></p>
      <?php if (!empty($profile['biography'])): ?><p class="profile-biography"><?= nl2br(Security::escape($profile['biography'])) ?></p><?php endif; ?>
    </div>
  </section>
  <section class="profile-stats" aria-label="<?= Security::escape($t('Member activity')) ?>">
    <article><strong><?= (int) $profile['post_count'] ?></strong><span><?= $t('Published posts') ?></span></article>
    <article><strong><?= (int) $profile['comment_count'] ?></strong><span><?= $t('Published comments') ?></span></article>
  </section>
  <?php if ($achievements): ?>
    <section class="profile-achievements">
      <h2><?= $t('Achievements') ?></h2>
      <div class="achievement-grid">
        <?php foreach ($achievements as $achievement): ?>
          <article class="achievement-badge"><span aria-hidden="true">✦</span><div><strong><?= Security::escape($achievement['title']) ?></strong><p><?= Security::escape($achievement['description']) ?></p></div></article>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endif; ?>
  <section class="profile-posts">
    <h2><?= $t('Recent discussions') ?></h2>
    <?php if (!$posts): ?>
      <div class="empty-state compact"><h3><?= $t('No published discussions yet') ?></h3></div>
    <?php else: ?>
      <?php foreach ($posts as $post): ?>
        <article class="profile-post">
          <div>
            <h3><a href="<?= APP_URL ?>/index.php?route=forum/details/<?= (int) $post['id'] ?>"><?= Security::escape($post['title']) ?></a></h3>
            <span><?= date('Y-m-d', strtotime($post['created_at'])) ?> · <?= (int) $post['comment_count'] ?> <?= $t('comments') ?></span>
          </div>
          <div class="reaction-counts">👍 <?= (int) $post['like_count'] ?> · 👎 <?= (int) $post['dislike_count'] ?></div>
        </article>
      <?php endforeach; ?>
    <?php endif; ?>
  </section>
</main>
<?php require dirname(__DIR__, 2) . '/layouts/front-footer.php'; ?>
