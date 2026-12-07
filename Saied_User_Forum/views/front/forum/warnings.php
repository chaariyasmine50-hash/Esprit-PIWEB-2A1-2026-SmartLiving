<?php
use Core\Security;
use Core\I18n;
$locale = I18n::locale();
$t = static fn(string $text): string => I18n::text($text, $locale);
$title = $t('Account Warnings');
require dirname(__DIR__, 2) . '/layouts/front-header.php';
?>
<main class="shell content-page warnings-page">
  <span class="eyebrow"><?= $t('Account notices') ?></span>
  <h1><?= $t('Your warnings') ?></h1>
  <p><?= $t('Warnings are moderation notices from the forum administrators.') ?></p>
  <?php if (array_filter($warnings, static fn(array $warning): bool => $warning['read_at'] === null)): ?>
    <form method="post" action="<?= APP_URL ?>/index.php?route=forum/readWarnings">
      <input type="hidden" name="csrf_token" value="<?= Security::escape($csrf) ?>">
      <button class="btn btn-secondary" type="submit"><?= $t('Mark all as read') ?></button>
    </form>
  <?php endif; ?>
  <?php if (!$warnings): ?>
    <div class="empty-state"><h3><?= $t('No warnings') ?></h3><p><?= $t('You have no account warnings.') ?></p></div>
  <?php else: ?>
    <?php foreach ($warnings as $warning): ?>
      <article class="warning-card">
        <div><strong><?= $t('Warning from') ?> <?= Security::escape($warning['admin_name'] ?? $t('Forum administration')) ?></strong><time><?= date('Y-m-d H:i', strtotime($warning['created_at'])) ?></time></div>
        <p><?= nl2br(Security::escape($warning['reason'])) ?></p>
      </article>
    <?php endforeach; ?>
  <?php endif; ?>
</main>
<?php require dirname(__DIR__, 2) . '/layouts/front-footer.php'; ?>
