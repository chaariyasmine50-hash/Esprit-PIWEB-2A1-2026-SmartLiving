<?php
use Core\Security;
use Core\I18n;
$locale = I18n::locale();
$t = static fn(string $text): string => I18n::text($text, $locale);
$title = $t('Community Forum');
require dirname(__DIR__, 2) . '/layouts/front-header.php';
?>
<main>
  <section class="hero">
    <div class="hero-shape shape-one"></div><div class="hero-shape shape-two"></div>
    <div class="shell hero-grid">
      <div class="hero-copy">
        <span class="eyebrow"><?= $t('Smart Living Community') ?></span>
        <h1><?= $t('Your City.') ?> <span><?= $t('Your Voice.') ?></span> <?= $t('Your Community.') ?></h1>
        <p><?= $t('Connect with citizens, share ideas, and help build a smarter, greener future.') ?></p>
        <div class="hero-actions">
          <a class="btn btn-primary" href="<?= APP_URL ?>/index.php?route=forum/create"><?= $t('Join the Discussion') ?> <span aria-hidden="true">→</span></a>
          <a class="btn btn-secondary" href="#discussions"><?= $t('Explore discussions') ?></a>
        </div>
      </div>
      <div class="hero-visual" aria-hidden="true">
        <div class="city-card"><span class="leaf leaf-a"></span><span class="leaf leaf-b"></span><div class="building b1"></div><div class="building b2"></div><div class="building b3"></div></div>
      </div>
    </div>
  </section>

  <section class="shell stats-grid" aria-label="<?= Security::escape($t('Community statistics')) ?>">
    <article><span class="stat-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M4 5h16v11H9l-5 4V5Z"/><path d="M8 9h8m-8 4h5"/></svg></span><div><strong><?= (int)$stats['total_posts'] ?></strong><span><?= $t('Total Posts') ?></span></div></article>
    <article><span class="stat-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M4 5h16v11H9l-5 4V5Z"/><path d="M8 9h8m-8 4h5"/></svg></span><div><strong><?= (int)$stats['total_comments'] ?></strong><span><?= $t('Total Comments') ?></span></div></article>
    <article><span class="stat-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 3 14.5 9.5 21 12l-6.5 2.5L12 21l-2.5-6.5L3 12l6.5-2.5L12 3Z"/></svg></span><div><strong><?= (int)$stats['active_discussions'] ?></strong><span><?= $t('Active Discussions') ?></span></div></article>
    <article><span class="stat-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="9" cy="8" r="3"/><path d="M3 20v-1a6 6 0 0 1 12 0v1H3Zm13-9a3 3 0 1 0-1-5.8M18 14a5 5 0 0 1 3 4.6v1h-3"/></svg></span><div><strong><?= (int)$stats['community_members'] ?></strong><span><?= $t('Community Members') ?></span></div></article>
  </section>

  <section class="shell discussion-section" id="discussions">
    <div class="section-heading">
      <div><span class="eyebrow"><?= $t('Smart Living Community') ?></span><h2><?= $savedOnly ? $t('Saved Discussions') : $t('Explore Discussions') ?></h2></div>
      <form class="search-form forum-filters" method="get" action="<?= APP_URL ?>/index.php">
        <input type="hidden" name="route" value="<?= $savedOnly ? 'forum/saved' : 'forum/index' ?>">
        <input name="q" value="<?= Security::escape($search) ?>" placeholder="<?= $t('Search discussions...') ?>" aria-label="<?= $t('Search discussions') ?>">
        <select name="category_id" aria-label="<?= Security::escape($t('Filter by category')) ?>">
          <option value=""><?= $t('All categories') ?></option>
          <?php foreach ($categories as $category): ?>
            <option value="<?= (int) $category['id'] ?>" <?= (int) ($categoryId ?? 0) === (int) $category['id'] ? 'selected' : '' ?>><?= Security::escape($category['name']) ?></option>
          <?php endforeach; ?>
        </select>
        <select name="sort" aria-label="<?= Security::escape($t('Sort discussions')) ?>">
          <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>><?= $t('Newest') ?></option>
          <option value="oldest" <?= $sort === 'oldest' ? 'selected' : '' ?>><?= $t('Oldest') ?></option>
          <option value="popular" <?= $sort === 'popular' ? 'selected' : '' ?>><?= $t('Most active') ?></option>
        </select>
        <button type="submit"><?= $t('Search') ?></button>
      </form>
    </div>
    <?php if ($savedOnly): ?><p><a href="<?= APP_URL ?>/index.php?route=forum/index"><?= $t('Browse all discussions') ?></a></p><?php endif; ?>
    <?php if ($search !== ''): ?><p class="search-feedback"><?= count($posts) ?> <?= $t('results for') ?> "<?= Security::escape($search) ?>"</p><?php endif; ?>
    <?php if (!$posts): ?>
      <div class="empty-state"><h3><?= $t('No discussions found') ?></h3><p><?= $t('Try another search or start the first conversation.') ?></p><a class="btn btn-primary" href="<?= APP_URL ?>/index.php?route=forum/create"><?= $t('Create Post') ?></a></div>
    <?php else: ?>
      <div class="post-grid">
        <?php foreach ($posts as $post): ?>
          <article class="post-card">
            <div class="post-card-meta"><span class="status-dot"></span><span><?= $t('Community discussion') ?></span></div>
            <h3><a href="<?= APP_URL ?>/index.php?route=forum/details/<?= (int)$post['id'] ?>"><?= Security::escape($post['title']) ?></a></h3>
            <p><?= Security::formatContent(mb_substr($post['content'], 0, 150)) ?><?= mb_strlen($post['content']) > 150 ? '...' : '' ?></p>
            <?php if (!empty($post['image_path'])): ?><a href="<?= APP_URL ?>/public/<?= Security::escape($post['image_path']) ?>" target="_blank" rel="noopener noreferrer"><img class="post-card-image" src="<?= APP_URL ?>/public/<?= Security::escape($post['image_path']) ?>" alt="<?= Security::escape($t('Image attached to this post')) ?>" loading="lazy"></a><?php endif; ?>
            <div class="post-author">
              <span class="avatar"><?php if (!empty($post['author_profile_image'])): ?><img src="<?= APP_URL ?>/public/<?= Security::escape($post['author_profile_image']) ?>" alt=""><?php else: ?><?= Security::escape(mb_substr($post['author_name'], 0, 1)) ?><?php endif; ?></span>
              <div><strong><a href="<?= APP_URL ?>/index.php?route=forum/profile/<?= (int)$post['user_id'] ?>"><?= Security::escape($post['author_name']) ?></a></strong><span><?= date('Y-m-d', strtotime($post['created_at'])) ?></span></div>
            </div>
            <div class="reaction-controls" data-reaction-url="<?= APP_URL ?>/index.php?route=reaction/toggle" data-target-type="post" data-target-id="<?= (int)$post['id'] ?>" data-csrf="<?= Security::escape($csrf) ?>">
              <?php if ($user): ?>
                <button type="button" class="reaction-button <?= ($post['user_reaction'] ?? '') === 'like' ? 'selected' : '' ?>" data-reaction="like" aria-pressed="<?= ($post['user_reaction'] ?? '') === 'like' ? 'true' : 'false' ?>">👍 <span data-count="likes"><?= (int)$post['like_count'] ?></span></button>
                <button type="button" class="reaction-button <?= ($post['user_reaction'] ?? '') === 'dislike' ? 'selected' : '' ?>" data-reaction="dislike" aria-pressed="<?= ($post['user_reaction'] ?? '') === 'dislike' ? 'true' : 'false' ?>">👎 <span data-count="dislikes"><?= (int)$post['dislike_count'] ?></span></button>
              <?php else: ?><a href="<?= APP_URL ?>/index.php?route=auth/login" aria-label="<?= Security::escape($t('Like')) ?>">👍 <?= (int)$post['like_count'] ?></a><span aria-label="<?= Security::escape($t('Dislike')) ?>">👎 <?= (int)$post['dislike_count'] ?></span><?php endif; ?>
              <span class="reaction-message" aria-live="polite"></span>
            </div>
            <div class="post-card-footer">
              <span>💬 <?= (int)$post['comment_count'] ?> <?= $t('comments') ?></span>
              <a href="<?= APP_URL ?>/index.php?route=forum/details/<?= (int)$post['id'] ?>"><?= $t('Read More') ?> →</a>
            </div>
            <div class="post-card-share">
              <button type="button" class="share-button" data-share data-share-url="<?= APP_URL ?>/index.php?route=forum/details/<?= (int) $post['id'] ?>" data-share-title="<?= Security::escape($post['title']) ?>"><?= $t('Share') ?></button>
              <span data-share-status aria-live="polite"></span>
            </div>
            <?php if ($user): ?>
              <form class="bookmark-form" method="post" action="<?= APP_URL ?>/index.php?route=forum/bookmark/<?= (int) $post['id'] ?>">
                <input type="hidden" name="csrf_token" value="<?= Security::escape($csrf) ?>">
                <input type="hidden" name="return_to" value="<?= $savedOnly ? 'saved' : 'index' ?>">
                <button type="submit" aria-pressed="<?= !empty($post['is_bookmarked']) ? 'true' : 'false' ?>"><?= !empty($post['is_bookmarked']) ? $t('Remove from saved') : $t('Save discussion') ?></button>
              </form>
            <?php endif; ?>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>
</main>
<?php require dirname(__DIR__, 2) . '/layouts/front-footer.php'; ?>

