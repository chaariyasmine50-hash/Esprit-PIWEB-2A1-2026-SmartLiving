<?php
use Core\Security;
use Core\I18n;
$locale = I18n::locale();
$t = static fn(string $text): string => I18n::text($text, $locale);
$title = $t('Create a Discussion');
require dirname(__DIR__, 2) . '/layouts/front-header.php';
?>
<main class="shell form-page">
  <div class="form-card">
    <a class="back-link" href="<?= APP_URL ?>/index.php?route=forum/index">← <?= $t('Cancel') ?></a>
    <span class="eyebrow"><?= $t('Share an idea') ?></span><h1><?= $t('Create a Discussion') ?></h1>
    <form method="post" enctype="multipart/form-data" action="<?= APP_URL ?>/index.php?route=forum/store" data-post-form novalidate>
      <input type="hidden" name="csrf_token" value="<?= Security::escape($csrf) ?>">
      <label for="title"><?= $t('Post title') ?></label>
      <input id="title" name="title" minlength="5" maxlength="150" required value="<?= Security::escape($old['title'] ?? '') ?>" placeholder="<?= Security::escape($t('What would you like to discuss?')) ?>">
      <?php if (!empty($errors['title'])): ?><span class="field-error"><?= Security::escape($errors['title']) ?></span><?php endif; ?>
      <label for="content"><?= $t('Content') ?></label>
      <div class="emoji-editor" data-emoji-picker>
        <button class="emoji-toggle" type="button" aria-expanded="false">😀 <?= $t('Add emoji') ?></button>
        <div class="emoji-options" hidden><?php foreach (['😀','😂','😍','👍','👎','❤️','🎉','🌱','🏙️','💡','👏','😊'] as $emoji): ?><button type="button" data-emoji-value="<?= $emoji ?>" aria-label="<?= Security::escape($t('Insert emoji')) ?> <?= $emoji ?>"><?= $emoji ?></button><?php endforeach; ?></div>
      </div>
      <textarea id="content" name="content" minlength="10" required rows="10" placeholder="<?= Security::escape($t('Describe the idea, challenge, or action for the community...')) ?>"><?= Security::escape($old['content'] ?? '') ?></textarea>
      <?php if (!empty($errors['content'])): ?><span class="field-error"><?= Security::escape($errors['content']) ?></span><?php endif; ?>
      <label for="post-image"><?= $t('Attach an image (JPG, PNG, WEBP; max 5 MB)') ?></label>
      <input id="post-image" type="file" name="image" accept="image/jpeg,image/png,image/webp">
      <?php if (!empty($errors['image'])): ?><span class="field-error"><?= Security::escape($errors['image']) ?></span><?php endif; ?>
      <div class="form-actions"><a class="btn btn-secondary" href="<?= APP_URL ?>/index.php?route=forum/index"><?= $t('Cancel') ?></a><button class="btn btn-primary" type="submit"><?= $t('Publish Post') ?></button></div>
    </form>
  </div>
</main>
<?php require dirname(__DIR__, 2) . '/layouts/front-footer.php'; ?>

