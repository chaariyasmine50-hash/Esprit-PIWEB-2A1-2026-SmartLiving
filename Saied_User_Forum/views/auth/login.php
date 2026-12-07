<?php
use Core\I18n;
use Core\Security;
$locale = I18n::locale();
$t = static fn(string $text): string => I18n::text($text, $locale);
$title = $t('Log in · Smart Living');
require dirname(__DIR__) . '/layouts/front-header.php';
?>
<main class="shell auth-page sl-auth-page">
  <section class="sl-auth-layout">
    <div class="sl-auth-art">
      <span class="eyebrow"><?= $t('Welcome back') ?></span>
      <h1><?= $t('Your city is waiting for you.') ?></h1>
      <p><?= $t('Sign in to connect with your community and follow what is happening in your neighbourhood.') ?></p>
      <ul>
        <li><?= $t('Join local conversations') ?></li>
        <li><?= $t('Share ideas for a greener city') ?></li>
        <li><?= $t('Keep track of your Smart Living account') ?></li>
      </ul>
    </div>
    <div class="auth-card sl-auth-card">
      <div class="sl-logo-heading">
        <img src="<?= APP_URL ?>/public/img/smartliving-logo.svg" alt="" width="58" height="58">
        <div><span class="eyebrow"><?= $t('Smart Living · Citizen portal') ?></span><h2><?= $t('Log in') ?></h2></div>
      </div>
      <p><?= $t('Enter your email and password to access your space.') ?></p>
      <?php if (!empty($errors['login'])): ?><div class="alert alert-error" role="alert"><?= Security::escape($errors['login']) ?></div><?php endif; ?>
      <form method="post" action="<?= APP_URL ?>/index.php?route=auth/authenticate" data-login-form novalidate>
        <input type="hidden" name="csrf_token" value="<?= Security::escape($csrf) ?>">
        <label for="login-email"><?= $t('Email address') ?></label><input id="login-email" type="email" name="email" required value="<?= Security::escape($email) ?>" autocomplete="email">
        <label for="login-password"><?= $t('Password') ?></label><input id="login-password" type="password" name="password" required autocomplete="current-password">
        <button class="btn btn-primary full" type="submit"><?= $t('Log in') ?></button>
      </form>
      <p class="auth-switch"><?= $t('New to Smart Living?') ?> <a href="<?= APP_URL ?>/index.php?route=auth/register"><?= $t('Create an account') ?></a></p>
    </div>
  </section>
</main>
<?php require dirname(__DIR__) . '/layouts/front-footer.php'; ?>
