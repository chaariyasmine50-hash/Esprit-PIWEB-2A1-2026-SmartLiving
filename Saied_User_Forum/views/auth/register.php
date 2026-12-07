<?php
use Core\I18n;
use Core\Security;
$locale = I18n::locale();
$t = static fn(string $text): string => I18n::text($text, $locale);
$title = $t('Sign up · Smart Living');
require dirname(__DIR__) . '/layouts/front-header.php';
$old = $old ?? [];
?>
<main class="shell auth-page sl-auth-page">
  <section class="sl-auth-layout sl-register-layout">
    <div class="sl-auth-art">
      <span class="eyebrow"><?= $t('Join Smart Living') ?></span>
      <h1><?= $t('A smarter city starts with you.') ?></h1>
      <p><?= $t('Create your citizen account and take part in conversations shaping your neighbourhood.') ?></p>
      <ul>
        <li><?= $t('Connect with local citizens') ?></li>
        <li><?= $t('Share community ideas') ?></li>
        <li><?= $t('Earn and keep your green points') ?></li>
      </ul>
    </div>
    <div class="auth-card sl-auth-card sl-register-card">
      <div class="sl-logo-heading">
        <img src="<?= APP_URL ?>/public/img/smartliving-logo.svg" alt="" width="58" height="58">
        <div><span class="eyebrow"><?= $t('Join Smart Living') ?></span><h2><?= $t('Create your account') ?></h2></div>
      </div>
      <p><?= $t('A smarter city starts with you.') ?></p>
      <form method="post" action="<?= APP_URL ?>/index.php?route=auth/store" data-smartliving-form novalidate>
        <input type="hidden" name="csrf_token" value="<?= Security::escape($csrf) ?>">
        <div class="sl-grid-2">
          <div><label for="reg-first"><?= $t('First name') ?></label><input id="reg-first" name="first_name" required minlength="2" maxlength="50" value="<?= Security::escape((string) ($old['first_name'] ?? '')) ?>"><?php if (!empty($errors['first_name'])): ?><span class="field-error"><?= Security::escape($errors['first_name']) ?></span><?php endif; ?></div>
          <div><label for="reg-last"><?= $t('Last name') ?></label><input id="reg-last" name="last_name" required minlength="2" maxlength="50" value="<?= Security::escape((string) ($old['last_name'] ?? '')) ?>"><?php if (!empty($errors['last_name'])): ?><span class="field-error"><?= Security::escape($errors['last_name']) ?></span><?php endif; ?></div>
        </div>
        <label for="reg-username"><?= $t('Username') ?></label><input id="reg-username" name="username" required minlength="3" maxlength="50" pattern="[A-Za-z0-9_\-]{3,50}" value="<?= Security::escape((string) ($old['username'] ?? '')) ?>"><?php if (!empty($errors['username'])): ?><span class="field-error"><?= Security::escape($errors['username']) ?></span><?php endif; ?>
        <label for="reg-email"><?= $t('Email address') ?></label><input id="reg-email" type="email" name="email" required maxlength="150" value="<?= Security::escape((string) ($old['email'] ?? '')) ?>"><?php if (!empty($errors['email'])): ?><span class="field-error"><?= Security::escape($errors['email']) ?></span><?php endif; ?>
        <div class="sl-grid-2">
          <div><label for="reg-password"><?= $t('Password') ?></label><input id="reg-password" type="password" name="password" required minlength="8" autocomplete="new-password"><?php if (!empty($errors['password'])): ?><span class="field-error"><?= Security::escape($errors['password']) ?></span><?php endif; ?></div>
          <div><label for="reg-confirm"><?= $t('Confirm password') ?></label><input id="reg-confirm" type="password" name="password_confirm" required minlength="8" autocomplete="new-password"><?php if (!empty($errors['password_confirm'])): ?><span class="field-error"><?= Security::escape($errors['password_confirm']) ?></span><?php endif; ?></div>
        </div>
        <p class="sl-help"><?= $t('Use at least 8 characters, including one letter and one number.') ?></p>
        <button class="btn btn-primary full" type="submit"><?= $t('Create my account') ?></button>
      </form>
      <p class="auth-switch"><?= $t('Already registered?') ?> <a href="<?= APP_URL ?>/index.php?route=auth/login"><?= $t('Log in') ?></a></p>
    </div>
  </section>
</main>
<?php require dirname(__DIR__) . '/layouts/front-footer.php'; ?>
