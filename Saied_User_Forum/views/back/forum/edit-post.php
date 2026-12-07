<?php
use Core\Security;
$title = 'Edit Post';
require dirname(__DIR__, 2) . '/layouts/admin-header.php';
?>
<div class="page-heading"><div><span><?= $t('Content management') ?></span><h1><?= $t('Edit Post') ?></h1></div></div>
<section class="admin-panel form-panel">
<form class="admin-form" method="post" enctype="multipart/form-data" action="<?= APP_URL ?>/index.php?route=admin/updatePost/<?= (int)$post['id'] ?>" data-post-form novalidate>
<input type="hidden" name="csrf_token" value="<?= Security::escape($csrf) ?>">
<div class="form-field">
  <label for="post-title"><?= $t('Title') ?></label>
  <input id="post-title" name="title" type="text" minlength="5" maxlength="150" required value="<?= Security::escape($post['title']) ?>">
  <?php if (!empty($errors['title'])): ?><span class="field-error"><?= Security::escape($t($errors['title'])) ?></span><?php endif; ?>
</div>
<div class="form-field">
  <label for="post-content"><?= $t('Content') ?></label>
  <div class="emoji-editor" data-emoji-picker>
    <button class="emoji-toggle" type="button" aria-expanded="false">😀 <?= $t('Add emoji') ?></button>
    <div class="emoji-options" hidden><?php foreach (['😀','😂','😍','👍','👎','❤️','🎉','🌱','🏙️','💡','👏','😊'] as $emoji): ?><button type="button" data-emoji-value="<?= $emoji ?>" aria-label="<?= Security::escape($t('Insert emoji')) ?> <?= $emoji ?>"><?= $emoji ?></button><?php endforeach; ?></div>
  </div>
  <textarea id="post-content" name="content" minlength="10" required rows="8"><?= Security::escape($post['content']) ?></textarea>
  <?php if (!empty($errors['content'])): ?><span class="field-error"><?= Security::escape($t($errors['content'])) ?></span><?php endif; ?>
</div>
<div class="form-field">
  <?php if (!empty($post['image_path'])): ?><img class="attached-image-preview" src="<?= APP_URL ?>/public/<?= Security::escape($post['image_path']) ?>" alt="<?= Security::escape($t('Current post attachment')) ?>"><?php endif; ?>
  <label for="post-image"><?= $t('Replace image (JPG, PNG, WEBP; max 5 MB)') ?></label>
  <input id="post-image" type="file" name="image" accept="image/jpeg,image/png,image/webp">
  <?php if (!empty($errors['image'])): ?><span class="field-error"><?= Security::escape($t($errors['image'])) ?></span><?php endif; ?>
</div>
<div class="form-field">
  <label for="post-status"><?= $t('Status') ?></label>
  <select id="post-status" name="status">
    <option value="published" <?= $post['status'] === 'published' ? 'selected' : '' ?>><?= $t('Published') ?></option>
    <option value="hidden" <?= $post['status'] === 'hidden' ? 'selected' : '' ?>><?= $t('Hidden') ?></option>
  </select>
  <span class="field-help"><?= $t('Hidden posts are only visible in the Back Office.') ?></span>
</div>
<div class="form-actions admin-form-actions">
  <a class="btn btn-secondary" href="<?= APP_URL ?>/index.php?route=admin/posts"><?= $t('Cancel') ?></a>
  <button class="btn btn-primary" type="submit"><?= $t('Save Changes') ?></button>
</div>
</form></section>
<?php require dirname(__DIR__, 2) . '/layouts/admin-footer.php'; ?>

