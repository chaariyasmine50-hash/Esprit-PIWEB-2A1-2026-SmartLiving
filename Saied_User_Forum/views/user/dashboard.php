<?php
use Core\Security;
use Core\I18n;
$locale = I18n::locale();
$t = static fn(string $text): string => I18n::text($text, $locale);
$title = $t('My Smart Living · Dashboard');
require dirname(__DIR__) . '/layouts/front-header.php';
?>
<main class="shell content-page sl-dashboard-page">
  <section class="sl-dashboard-hero">
    <div>
      <span class="eyebrow"><?= $t('Your Smart Living space') ?></span>
      <h1><?= $t('Welcome,') ?> <?= Security::escape($account['first_name']) ?>.</h1>
      <p><?= $t('Manage your account and take part in your community.') ?></p>
      <a class="btn btn-primary" href="<?= APP_URL ?>/index.php?route=forum/index"><?= $t('Explore the community forum') ?></a>
    </div>
    <div class="sl-dashboard-points"><span><?= $t('Green points') ?></span><strong><?= (int) $account['points'] ?></strong></div>
  </section>

  <section class="sl-dashboard-grid" aria-label="<?= Security::escape($t('Account overview and services')) ?>">
    <article class="sl-panel">
      <h2><?= $t('Your account') ?></h2>
      <dl class="sl-account-details">
        <div><dt><?= $t('Name') ?></dt><dd><?= Security::escape($account['name']) ?></dd></div>
        <div><dt><?= $t('Username') ?></dt><dd>@<?= Security::escape($account['username']) ?></dd></div>
        <div><dt><?= $t('Email') ?></dt><dd><?= Security::escape($account['email']) ?></dd></div>
        <div><dt><?= $t('Role') ?></dt><dd><?= Security::escape($t(ucfirst($account['role']))) ?></dd></div>
        <div><dt><?= $t('Account status') ?></dt><dd><span class="sl-status <?= $account['status'] === 'active' ? 'is-active' : 'is-blocked' ?>"><?= Security::escape($t(ucfirst($account['status']))) ?></span></dd></div>
      </dl>
      <a class="btn btn-secondary" href="<?= APP_URL ?>/index.php?route=user/profile"><?= $t('View and edit profile') ?></a>
    </article>
    <article class="sl-panel sl-dashboard-service">
      <span class="sl-service-icon" aria-hidden="true">◎</span>
      <div><h2><?= $t('Community forum') ?></h2><p><?= $t('Share ideas, publish posts, comment, and react to discussions with other citizens.') ?></p></div>
      <a class="btn btn-primary" href="<?= APP_URL ?>/index.php?route=forum/index"><?= $t('Visit the forum') ?></a>
    </article>
    <article class="sl-panel sl-dashboard-service">
      <span class="sl-service-icon" aria-hidden="true">✦</span>
      <div><h2><?= $t('Notifications') ?></h2><p><?= $t('Review replies, reactions, warnings and moderation updates.') ?></p></div>
      <a class="btn btn-secondary" href="<?= APP_URL ?>/index.php?route=notification/index"><?= $t('View notifications') ?></a>
    </article>
  </section>
</main>
<?php require dirname(__DIR__) . '/layouts/front-footer.php'; ?>
