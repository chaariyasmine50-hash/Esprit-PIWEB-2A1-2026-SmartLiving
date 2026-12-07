<?php
use Core\Security;
$title = 'Create Comment';
require dirname(__DIR__, 2) . '/layouts/admin-header.php';
?>
<div class="page-heading"><div><span><?= $t('Content management') ?></span><h1><?= $t('Create Comment') ?></h1></div></div>
<section class="admin-panel form-panel">
<form class="admin-form" method="post" enctype="multipart/form-data" action="<?= APP_URL ?>/index.php?route=admin/storeComment" data-comment-form novalidate>
<input type="hidden" name="csrf_token" value="<?= Security::escape($csrf) ?>">
<div class="form-field">
  <label for="comment-post"><?= $t('Related Post') ?></label>
  <select id="comment-post" name="post_id" required>
    <option value=""><?= $t('Select a post') ?></option>
    <?php foreach ($posts as $post): ?>
      <option value="<?= (int)$post['id'] ?>" <?= ((int)($old['post_id'] ?? 0) === (int)$post['id']) ? 'selected' : '' ?>><?= Security::escape($post['title']) ?></option>
    <?php endforeach; ?>
  </select>
  <?php if (!empty($errors['post_id'])): ?><span class="field-error"><?= Security::escape($t($errors['post_id'])) ?></span><?php endif; ?>
</div>
<div class="form-field">
  <label for="comment-content"><?= $t('Comment') ?></label>
  <div class="emoji-editor" data-emoji-picker>
    <button class="emoji-toggle" type="button" aria-expanded="false">😀 <?= $t('Add emoji') ?></button>
    <div class="emoji-options" hidden><?php foreach (['😀','😂','😍','👍','👎','❤️','🎉','🌱','🏙️','💡','👏','😊'] as $emoji): ?><button type="button" data-emoji-value="<?= $emoji ?>" aria-label="<?= Security::escape($t('Insert emoji')) ?> <?= $emoji ?>"><?= $emoji ?></button><?php endforeach; ?></div>
  </div>
  <textarea id="comment-content" name="content" minlength="2" maxlength="1000" required rows="7" placeholder="<?= Security::escape($t('Write a helpful community comment...')) ?>"><?= Security::escape($old['content'] ?? '') ?></textarea>
  <?php if (!empty($errors['content'])): ?><span class="field-error"><?= Security::escape($t($errors['content'])) ?></span><?php endif; ?>
</div>
<div class="form-field">
  <label for="comment-image"><?= $t('Attach an image (JPG, PNG, WEBP; max 5 MB)') ?></label>
  <input id="comment-image" type="file" name="image" accept="image/jpeg,image/png,image/webp">
  <?php if (!empty($errors['image'])): ?><span class="field-error"><?= Security::escape($t($errors['image'])) ?></span><?php endif; ?>
</div>
<div class="form-field">
  <label for="comment-status"><?= $t('Status') ?></label>
  <select id="comment-status" name="status">
    <option value="published"><?= $t('Published') ?></option>
    <option value="hidden"><?= $t('Hidden') ?></option>
  </select>
</div>
<div class="form-actions admin-form-actions">
  <a class="btn btn-secondary" href="<?= APP_URL ?>/index.php?route=admin/comments"><?= $t('Cancel') ?></a>
  <button class="btn btn-primary" type="submit"><?= $t('Create Comment') ?></button>
</div>
</form></section>
<?php require dirname(__DIR__, 2) . '/layouts/admin-footer.php'; ?>

