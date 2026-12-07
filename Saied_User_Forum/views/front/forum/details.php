<?php
use Core\Auth;
use Core\I18n;
use Core\Security;
$locale = I18n::locale();
$t = static fn(string $text): string => I18n::text($text, $locale);
$title = $post['title'];
require dirname(__DIR__, 2) . '/layouts/front-header.php';
$user = Auth::user();
$commentErrors = $_SESSION['comment_errors'] ?? [];
unset($_SESSION['comment_errors']);
$commentsById = [];
foreach ($comments as $commentRow) {
    $commentsById[(int) $commentRow['id']] = $commentRow;
}
$commentDepths = [];
foreach ($comments as $commentRow) {
    $depth = 0;
    $parentId = (int) ($commentRow['parent_id'] ?? 0);
    while ($parentId > 0 && isset($commentsById[$parentId]) && $depth < 8) {
        $depth++;
        $parentId = (int) ($commentsById[$parentId]['parent_id'] ?? 0);
    }
    $commentDepths[(int) $commentRow['id']] = $depth;
}
?>
<main class="shell content-page">
  <article class="detail-card">
    <a class="back-link" href="<?= APP_URL ?>/index.php?route=forum/index">← <?= $t('Back to discussions') ?></a>
    <span class="eyebrow"><?= $t('Community discussion') ?></span>
    <h1><?= Security::escape($post['title']) ?></h1>
    <div class="detail-meta"><span class="avatar"><?php if (!empty($post['author_profile_image'])): ?><img src="<?= APP_URL ?>/public/<?= Security::escape($post['author_profile_image']) ?>" alt=""><?php else: ?><?= Security::escape(mb_substr($post['author_name'], 0, 1)) ?><?php endif; ?></span><div><strong><a href="<?= APP_URL ?>/index.php?route=forum/profile/<?= (int)$post['user_id'] ?>"><?= Security::escape($post['author_name']) ?></a></strong><span><?= date('F j, Y', strtotime($post['created_at'])) ?> · <?= (int)$post['comment_count'] ?> <?= $t('comments') ?><?= !empty($post['category_name']) ? ' · ' . Security::escape($post['category_name']) : '' ?></span></div></div>
    <?php if ($user && (Auth::isAdmin() || (int)$post['user_id'] === (int)$user['id'])): ?>
      <div class="detail-actions">
        <a class="btn btn-secondary" href="<?= APP_URL ?>/index.php?route=forum/edit/<?= (int)$post['id'] ?>"><?= $t('Edit Post') ?></a>
        <form method="post" action="<?= APP_URL ?>/index.php?route=forum/delete/<?= (int)$post['id'] ?>" onsubmit="return confirm(<?= Security::escape(json_encode($t('Delete this post and all its comments?'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP)) ?>);">
          <input type="hidden" name="csrf_token" value="<?= Security::escape($csrf) ?>"><button class="btn btn-danger" type="submit"><?= $t('Delete Post') ?></button>
        </form>
      </div>
    <?php endif; ?>
    <div class="post-content"><?= Security::formatContent($post['content']) ?></div>
    <?php if (!empty($post['image_path'])): ?><a href="<?= APP_URL ?>/public/<?= Security::escape($post['image_path']) ?>" target="_blank" rel="noopener noreferrer"><img class="content-image" src="<?= APP_URL ?>/public/<?= Security::escape($post['image_path']) ?>" alt="<?= Security::escape($t('Image attached to this post')) ?>"></a><?php endif; ?>
    <div class="reaction-controls detail-reactions" data-reaction-url="<?= APP_URL ?>/index.php?route=reaction/toggle" data-target-type="post" data-target-id="<?= (int)$post['id'] ?>" data-csrf="<?= Security::escape($csrf) ?>">
      <?php if ($user): ?>
        <button type="button" class="reaction-button <?= ($post['user_reaction'] ?? '') === 'like' ? 'selected' : '' ?>" data-reaction="like" aria-pressed="<?= ($post['user_reaction'] ?? '') === 'like' ? 'true' : 'false' ?>">👍 <?= $t('Like') ?> <span data-count="likes"><?= (int)$post['like_count'] ?></span></button>
        <button type="button" class="reaction-button <?= ($post['user_reaction'] ?? '') === 'dislike' ? 'selected' : '' ?>" data-reaction="dislike" aria-pressed="<?= ($post['user_reaction'] ?? '') === 'dislike' ? 'true' : 'false' ?>">👎 <?= $t('Dislike') ?> <span data-count="dislikes"><?= (int)$post['dislike_count'] ?></span></button>
      <?php else: ?><a class="reaction-button" href="<?= APP_URL ?>/index.php?route=auth/login">👍 <?= (int)$post['like_count'] ?></a><span class="reaction-button">👎 <?= (int)$post['dislike_count'] ?></span><?php endif; ?>
      <span class="reaction-message" aria-live="polite"></span>
    </div>
    <?php if ($user): ?>
      <details class="report-details">
        <summary><?= $t('Report discussion') ?></summary>
        <form method="post" action="<?= APP_URL ?>/index.php?route=report/store" class="report-form">
          <input type="hidden" name="csrf_token" value="<?= Security::escape($csrf) ?>">
          <input type="hidden" name="target_type" value="post">
          <input type="hidden" name="target_id" value="<?= (int) $post['id'] ?>">
          <label><?= $t('Reason') ?>
            <select name="reason" required>
              <option value=""><?= $t('Select a reason') ?></option><option value="spam"><?= $t('Spam') ?></option>
              <option value="harassment"><?= $t('Harassment') ?></option><option value="misinformation"><?= $t('Misinformation') ?></option>
              <option value="other"><?= $t('Other') ?></option>
            </select>
          </label>
          <label><?= $t('Additional details') ?> <textarea name="details" maxlength="2000"></textarea></label>
          <button class="btn btn-secondary btn-small" type="submit"><?= $t('Submit report') ?></button>
        </form>
      </details>
    <?php endif; ?>
    <div class="post-share">
      <button type="button" class="share-button" data-share data-share-url="<?= APP_URL ?>/index.php?route=forum/details/<?= (int) $post['id'] ?>" data-share-title="<?= Security::escape($post['title']) ?>"><?= $t('Share discussion') ?></button>
      <span data-share-status aria-live="polite"></span>
    </div>
  </article>

  <section class="comments-section">
    <h2><?= $t('Community Comments') ?> <span><?= (int)$post['comment_count'] ?></span></h2>
    <?php foreach ($comments as $comment): ?>
      <article class="comment-card" id="comment-<?= (int)$comment['id'] ?>" style="--comment-depth: <?= min(4, $commentDepths[(int) $comment['id']] ?? 0) ?>">
        <span class="avatar"><?php if (!empty($comment['author_profile_image'])): ?><img src="<?= APP_URL ?>/public/<?= Security::escape($comment['author_profile_image']) ?>" alt=""><?php else: ?><?= Security::escape(mb_substr($comment['author_name'], 0, 1)) ?><?php endif; ?></span>
        <div class="comment-body">
          <div class="comment-head"><div><strong><a href="<?= APP_URL ?>/index.php?route=forum/profile/<?= (int)$comment['user_id'] ?>"><?= Security::escape($comment['author_name']) ?></a></strong><time><?= date('M j, Y', strtotime($comment['created_at'])) ?></time></div></div>
          <p><?= Security::formatContent($comment['content']) ?></p>
          <?php if (!empty($comment['image_path'])): ?><a href="<?= APP_URL ?>/public/<?= Security::escape($comment['image_path']) ?>" target="_blank" rel="noopener noreferrer"><img class="comment-image" src="<?= APP_URL ?>/public/<?= Security::escape($comment['image_path']) ?>" alt="<?= Security::escape($t('Image attached to this comment')) ?>" loading="lazy"></a><?php endif; ?>
          <div class="reaction-controls" data-reaction-url="<?= APP_URL ?>/index.php?route=reaction/toggle" data-target-type="comment" data-target-id="<?= (int)$comment['id'] ?>" data-csrf="<?= Security::escape($csrf) ?>">
            <?php if ($user): ?>
              <button type="button" class="reaction-button <?= ($comment['user_reaction'] ?? '') === 'like' ? 'selected' : '' ?>" data-reaction="like" aria-pressed="<?= ($comment['user_reaction'] ?? '') === 'like' ? 'true' : 'false' ?>">👍 <span data-count="likes"><?= (int)$comment['like_count'] ?></span></button>
              <button type="button" class="reaction-button <?= ($comment['user_reaction'] ?? '') === 'dislike' ? 'selected' : '' ?>" data-reaction="dislike" aria-pressed="<?= ($comment['user_reaction'] ?? '') === 'dislike' ? 'true' : 'false' ?>">👎 <span data-count="dislikes"><?= (int)$comment['dislike_count'] ?></span></button>
            <?php else: ?><a class="reaction-button" href="<?= APP_URL ?>/index.php?route=auth/login">👍 <?= (int)$comment['like_count'] ?></a><span class="reaction-button">👎 <?= (int)$comment['dislike_count'] ?></span><?php endif; ?>
            <span class="reaction-message" aria-live="polite"></span>
          </div>
          <?php if ($user): ?>
            <details class="reply-details">
              <summary><?= $t('Reply') ?></summary>
              <form class="reply-form" method="post" action="<?= APP_URL ?>/index.php?route=comment/store" data-comment-form novalidate>
                <input type="hidden" name="csrf_token" value="<?= Security::escape($csrf) ?>">
                <input type="hidden" name="post_id" value="<?= (int) $post['id'] ?>">
                <input type="hidden" name="parent_id" value="<?= (int) $comment['id'] ?>">
                <textarea name="content" minlength="2" maxlength="1000" required placeholder="<?= Security::escape($t('Write a reply...')) ?>"></textarea>
                <button class="btn btn-primary btn-small" type="submit"><?= $t('Post Reply') ?></button>
              </form>
            </details>
            <details class="report-details">
              <summary><?= $t('Report comment') ?></summary>
              <form method="post" action="<?= APP_URL ?>/index.php?route=report/store" class="report-form">
                <input type="hidden" name="csrf_token" value="<?= Security::escape($csrf) ?>">
                <input type="hidden" name="target_type" value="comment">
                <input type="hidden" name="target_id" value="<?= (int) $comment['id'] ?>">
                <label><?= $t('Reason') ?>
                  <select name="reason" required>
                    <option value=""><?= $t('Select a reason') ?></option><option value="spam"><?= $t('Spam') ?></option>
                    <option value="harassment"><?= $t('Harassment') ?></option><option value="misinformation"><?= $t('Misinformation') ?></option>
                    <option value="other"><?= $t('Other') ?></option>
                  </select>
                </label>
                <label><?= $t('Additional details') ?> <textarea name="details" maxlength="2000"></textarea></label>
                <button class="btn btn-secondary btn-small" type="submit"><?= $t('Submit report') ?></button>
              </form>
            </details>
          <?php endif; ?>
          <?php if ($user && (Auth::isAdmin() || (int)$comment['user_id'] === (int)$user['id'])): ?>
            <details class="comment-edit">
              <summary><?= $t('Edit') ?></summary>
              <form method="post" enctype="multipart/form-data" action="<?= APP_URL ?>/index.php?route=comment/update/<?= (int)$comment['id'] ?>" data-comment-form novalidate>
                <input type="hidden" name="csrf_token" value="<?= Security::escape($csrf) ?>">
                <div class="emoji-editor" data-emoji-picker>
                  <button class="emoji-toggle" type="button" aria-expanded="false">😀 <?= $t('Add emoji') ?></button>
                  <div class="emoji-options" hidden><?php foreach (['😀','😂','😍','👍','👎','❤️','🎉','🌱','🏙️','💡','👏','😊'] as $emoji): ?><button type="button" data-emoji-value="<?= $emoji ?>" aria-label="<?= Security::escape($t('Insert emoji')) ?> <?= $emoji ?>"><?= $emoji ?></button><?php endforeach; ?></div>
                </div>
                <textarea name="content" minlength="2" maxlength="1000" required><?= Security::escape($comment['content']) ?></textarea>
                <?php if (!empty($comment['image_path'])): ?><img class="attached-image-preview" src="<?= APP_URL ?>/public/<?= Security::escape($comment['image_path']) ?>" alt="<?= Security::escape($t('Current comment attachment')) ?>"><?php endif; ?>
                <label><?= $t('Replace image (JPG, PNG, WEBP; max 5 MB)') ?><input type="file" name="image" accept="image/jpeg,image/png,image/webp"></label>
                <?php if (!empty($commentErrors['image'])): ?><span class="field-error"><?= Security::escape($commentErrors['image']) ?></span><?php endif; ?>
                <button class="btn btn-primary btn-small" type="submit"><?= $t('Save Comment') ?></button>
              </form>
            </details>
            <form class="inline-delete" method="post" action="<?= APP_URL ?>/index.php?route=comment/delete/<?= (int)$comment['id'] ?>" onsubmit="return confirm(<?= Security::escape(json_encode($t('Delete this comment?'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP)) ?>);">
              <input type="hidden" name="csrf_token" value="<?= Security::escape($csrf) ?>"><button type="submit"><?= $t('Delete') ?></button>
            </form>
          <?php endif; ?>
        </div>
      </article>
    <?php endforeach; ?>
    <?php if (!$comments): ?><div class="empty-state compact"><h3><?= $t('Start the conversation') ?></h3><p><?= $t('Be the first member to share a perspective.') ?></p></div><?php endif; ?>

    <?php if ($user): ?>
      <form class="comment-form" method="post" enctype="multipart/form-data" action="<?= APP_URL ?>/index.php?route=comment/store" data-comment-form novalidate>
        <h3><?= $t('Add a Comment') ?></h3>
        <input type="hidden" name="csrf_token" value="<?= Security::escape($csrf) ?>">
        <input type="hidden" name="post_id" value="<?= (int)$post['id'] ?>">
        <div class="emoji-editor" data-emoji-picker>
          <button class="emoji-toggle" type="button" aria-expanded="false">😀 <?= $t('Add emoji') ?></button>
          <div class="emoji-options" hidden><?php foreach (['😀','😂','😍','👍','👎','❤️','🎉','🌱','🏙️','💡','👏','😊'] as $emoji): ?><button type="button" data-emoji-value="<?= $emoji ?>" aria-label="<?= Security::escape($t('Insert emoji')) ?> <?= $emoji ?>"><?= $emoji ?></button><?php endforeach; ?></div>
        </div>
        <textarea name="content" minlength="2" maxlength="1000" required placeholder="<?= Security::escape($t('Share your idea with the community...')) ?>"><?= Security::escape($commentErrors['old'] ?? '') ?></textarea>
        <label class="file-label"><?= $t('Attach an image (JPG, PNG, WEBP; max 5 MB)') ?><input type="file" name="image" accept="image/jpeg,image/png,image/webp"></label>
        <?php if (!empty($commentErrors['content'])): ?><span class="field-error"><?= Security::escape($commentErrors['content']) ?></span><?php endif; ?>
        <?php if (!empty($commentErrors['post'])): ?><span class="field-error"><?= Security::escape($commentErrors['post']) ?></span><?php endif; ?>
        <?php if (!empty($commentErrors['image'])): ?><span class="field-error"><?= Security::escape($commentErrors['image']) ?></span><?php endif; ?>
        <?php if (!empty($commentErrors['parent_id'])): ?><span class="field-error"><?= Security::escape($commentErrors['parent_id']) ?></span><?php endif; ?>
        <button class="btn btn-primary" type="submit"><?= $t('Post Comment') ?></button>
      </form>
    <?php else: ?>
      <div class="login-prompt"><?= $t('Join the conversation.') ?> <a href="<?= APP_URL ?>/index.php?route=auth/login"><?= $t('Login') ?></a> or <a href="<?= APP_URL ?>/index.php?route=auth/register"><?= $t('Register') ?></a>.</div>
    <?php endif; ?>
  </section>
</main>
<?php require dirname(__DIR__, 2) . '/layouts/front-footer.php'; ?>

