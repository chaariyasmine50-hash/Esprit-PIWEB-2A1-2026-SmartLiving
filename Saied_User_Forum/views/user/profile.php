<?php
use Core\Security;
use Core\I18n;
$locale = I18n::locale();
$t = static fn(string $text): string => I18n::text($text, $locale);
$title = $t('My account') . ' · Smart Living';
require dirname(__DIR__) . '/layouts/front-header.php';
$old = $old ?? [];
$val = static fn(string $key): string => Security::escape((string) ($old[$key] ?? $account[$key] ?? ''));
?>
<main class="shell content-page sl-profile-page">
  <div class="sl-page-heading"><span class="eyebrow"><?= $t('Smart Living · User module') ?></span><h1><?= $t('My account') ?></h1><p><?= $t('Manage your personal information, password and account.') ?></p></div>
  <section class="sl-account-banner">
    <?php if (!empty($account['cover_image_path'])): ?><img class="sl-account-cover" src="<?= APP_URL ?>/public/<?= Security::escape($account['cover_image_path']) ?>" alt="<?= Security::escape($t('Your profile cover')) ?>"><?php endif; ?>
    <span class="sl-avatar"><?php if (!empty($account['profile_image_path'])): ?><img src="<?= APP_URL ?>/public/<?= Security::escape($account['profile_image_path']) ?>" alt="<?= Security::escape($t('Profile picture')) ?>"><?php else: ?><?= Security::escape(mb_strtoupper(mb_substr((string) $account['first_name'], 0, 1))) ?><?php endif; ?></span>
    <div><h2><?= Security::escape($account['name']) ?></h2><span>@<?= Security::escape($account['username']) ?> · <?= Security::escape($t(ucfirst($account['role']))) ?> · <?= $t('Account status') ?>: <?= Security::escape($t(ucfirst($account['status']))) ?></span></div>
    <div class="sl-points"><strong><?= (int) $account['points'] ?></strong><span><?= $t('Green points') ?></span></div>
  </section>
  <div class="sl-profile-grid">
    <section class="sl-panel">
      <h2><?= $t('Personal information') ?></h2>
      <?php foreach ($errors as $error): ?><div class="alert alert-error" role="alert"><?= Security::escape($t($error)) ?></div><?php endforeach; ?>
      <form method="post" enctype="multipart/form-data" action="<?= APP_URL ?>/index.php?route=user/updateProfile" data-smartliving-form novalidate>
        <input type="hidden" name="csrf_token" value="<?= Security::escape($csrf) ?>">
        <div class="sl-grid-2"><div><label for="first_name"><?= $t('First name') ?></label><input id="first_name" name="first_name" required value="<?= $val('first_name') ?>"></div><div><label for="last_name"><?= $t('Last name') ?></label><input id="last_name" name="last_name" required value="<?= $val('last_name') ?>"></div></div>
        <label for="username"><?= $t('Username') ?></label><input id="username" name="username" required pattern="[A-Za-z0-9_\-]{3,50}" value="<?= $val('username') ?>">
        <label for="email"><?= $t('Email') ?></label><input id="email" type="email" name="email" required value="<?= $val('email') ?>">
        <label for="biography"><?= $t('Biography') ?></label><textarea id="biography" name="biography" maxlength="500" rows="4"><?= $val('biography') ?></textarea>
        <label for="profile_image"><?= $t('Profile picture (JPG, PNG or WEBP; max 5 MB)') ?></label><input id="profile_image" type="file" name="profile_image" accept="image/jpeg,image/png,image/webp">
        <label for="cover_image"><?= $t('Cover picture (JPG, PNG or WEBP; max 5 MB)') ?></label><input id="cover_image" type="file" name="cover_image" accept="image/jpeg,image/png,image/webp">
        <div class="sl-grid-2">
          <div><label for="preferred_language"><?= $t('Language') ?></label><select id="preferred_language" name="preferred_language"><option value="en" <?= $val('preferred_language') === 'en' ? 'selected' : '' ?>>English</option><option value="fr" <?= $val('preferred_language') === 'fr' ? 'selected' : '' ?>>Français</option><option value="ar" <?= $val('preferred_language') === 'ar' ? 'selected' : '' ?>>العربية</option></select></div>
          <div><label for="theme_preference"><?= $t('Theme') ?></label><select id="theme_preference" name="theme_preference"><option value="system" <?= $val('theme_preference') === 'system' ? 'selected' : '' ?>><?= $t('System') ?></option><option value="light" <?= $val('theme_preference') === 'light' ? 'selected' : '' ?>><?= $t('Light') ?></option><option value="dark" <?= $val('theme_preference') === 'dark' ? 'selected' : '' ?>><?= $t('Dark') ?></option></select></div>
        </div>
        <?php if (!empty($errors['image'])): ?><div class="alert alert-error" role="alert"><?= Security::escape($t($errors['image'])) ?></div><?php endif; ?>
        <button class="btn btn-primary" type="submit"><?= $t('Save changes') ?></button>
      </form>
    </section>
    <div class="sl-panel-stack">
      <section class="sl-panel" id="password"><h2><?= $t('Change password') ?></h2>
        <?php foreach ($passwordErrors as $error): ?><div class="alert alert-error" role="alert"><?= Security::escape($t($error)) ?></div><?php endforeach; ?>
        <form method="post" action="<?= APP_URL ?>/index.php?route=user/changePassword" data-smartliving-form novalidate>
          <input type="hidden" name="csrf_token" value="<?= Security::escape($csrf) ?>">
          <label for="current_password"><?= $t('Current password') ?></label><input id="current_password" name="current_password" type="password" required autocomplete="current-password">
          <label for="new_password"><?= $t('New password') ?></label><input id="new_password" name="new_password" type="password" required minlength="8" autocomplete="new-password">
          <label for="new_password_confirm"><?= $t('Confirm new password') ?></label><input id="new_password_confirm" name="new_password_confirm" type="password" required minlength="8" autocomplete="new-password">
          <button class="btn btn-primary" type="submit"><?= $t('Update password') ?></button>
        </form>
      </section>
      <section class="sl-panel sl-danger" id="delete"><h2><?= $t('Delete my account') ?></h2><p><?= $t('This permanently removes your account and its related forum content.') ?></p>
        <?php foreach ($deleteErrors as $error): ?><div class="alert alert-error" role="alert"><?= Security::escape($t($error)) ?></div><?php endforeach; ?>
        <form method="post" action="<?= APP_URL ?>/index.php?route=user/deleteAccount" data-confirm="<?= Security::escape($t('Delete your account and all its posts/comments? This cannot be undone.')) ?>">
          <input type="hidden" name="csrf_token" value="<?= Security::escape($csrf) ?>">
          <label for="delete_password"><?= $t('Confirm with your password') ?></label><input id="delete_password" name="password" type="password" required autocomplete="current-password">
          <button class="sl-danger-button" type="submit"><?= $t('Delete my account') ?></button>
        </form>
      </section>
    </div>
  </div>
</main>
<?php require dirname(__DIR__) . '/layouts/front-footer.php'; ?>
