<?php
use Core\Security;
$editing = $account !== null;
$title = $editing ? 'Edit user' : 'Create user';
require dirname(__DIR__, 2) . '/layouts/admin-header.php';
$old = $old ?? [];
$val = static fn(string $key, string $default = ''): string => Security::escape((string) ($old[$key] ?? $account[$key] ?? $default));
$selectedRole = (string) ($old['role'] ?? $account['role'] ?? 'user');
$selectedStatus = (string) ($old['status'] ?? $account['status'] ?? 'active');
?>
<div class="page-heading"><div><span><?= $t('Smart Living · User management') ?></span><h1><?= $editing ? $t('Edit user') : $t('Create user') ?></h1></div><a class="action" href="<?= APP_URL ?>/index.php?route=admin/users">← <?= $t('Back to users') ?></a></div>
<section class="admin-panel sl-admin-form">
  <p><?= $t('Use the same name and username rules as the Smart Living user module.') ?></p>
  <?php foreach ($errors as $error): ?><div class="alert alert-error" role="alert"><?= Security::escape($t($error)) ?></div><?php endforeach; ?>
  <form method="post" action="<?= APP_URL ?>/index.php?route=user/<?= $editing ? 'update/' . (int) $account['id'] : 'store' ?>" data-smartliving-form novalidate>
    <input type="hidden" name="csrf_token" value="<?= Security::escape($csrf) ?>">
    <div class="sl-grid-2"><div><label for="first_name"><?= $t('First name') ?></label><input id="first_name" name="first_name" required value="<?= $val('first_name') ?>"></div><div><label for="last_name"><?= $t('Last name') ?></label><input id="last_name" name="last_name" required value="<?= $val('last_name') ?>"></div></div>
    <div class="sl-grid-2"><div><label for="username"><?= $t('Username') ?></label><input id="username" name="username" required pattern="[A-Za-z0-9_\-]{3,50}" value="<?= $val('username') ?>"></div><div><label for="email"><?= $t('Email') ?></label><input id="email" type="email" name="email" required value="<?= $val('email') ?>"></div></div>
    <div class="sl-grid-2"><div><label for="role"><?= $t('Role') ?></label><select id="role" name="role"><option value="user" <?= $selectedRole === 'user' ? 'selected' : '' ?>><?= $t('User') ?></option><option value="admin" <?= $selectedRole === 'admin' ? 'selected' : '' ?>><?= $t('Admin') ?></option></select></div><div><label for="status"><?= $t('Status') ?></label><select id="status" name="status"><option value="active" <?= $selectedStatus === 'active' ? 'selected' : '' ?>><?= $t('Active') ?></option><option value="blocked" <?= $selectedStatus === 'blocked' ? 'selected' : '' ?>><?= $t('Blocked') ?></option></select></div></div>
    <label for="points"><?= $t('Green points') ?></label><input id="points" name="points" type="number" min="0" max="9999999" required value="<?= $val('points', '0') ?>">
    <div class="sl-grid-2"><div><label for="password"><?= $t('Password') ?> <?= $editing ? '(' . $t('leave blank to keep') . ')' : '' ?></label><input id="password" name="password" type="password" <?= $editing ? '' : 'required' ?> minlength="8" autocomplete="new-password"></div><div><label for="password_confirm"><?= $t('Confirm password') ?></label><input id="password_confirm" name="password_confirm" type="password" <?= $editing ? '' : 'required' ?> autocomplete="new-password"></div></div>
    <p class="sl-help"><?= $t('Passwords need 8+ characters, one letter and one digit.') ?></p>
    <button class="btn btn-primary" type="submit"><?= $editing ? $t('Save user') : $t('Create user') ?></button>
  </form>
</section>
<?php require dirname(__DIR__, 2) . '/layouts/admin-footer.php'; ?>
