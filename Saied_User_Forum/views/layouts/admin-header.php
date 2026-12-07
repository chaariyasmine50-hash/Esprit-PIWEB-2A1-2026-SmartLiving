<?php
use Core\Auth;
use Core\I18n;
use Core\Security;
use Core\Url;
$user = Auth::user();
$currentRoute = $_GET['route'] ?? '';
$locale = I18n::locale();
$t = static fn(string $text): string => I18n::text($text, $locale);
$title = I18n::text((string) ($title ?? 'Admin'), $locale);
$adminName = (string) ($user['name'] ?? 'Administrator');
$adminInitial = mb_strtoupper(mb_substr($adminName, 0, 1));
$languageNames = ['en' => 'English', 'fr' => 'Français', 'ar' => 'العربية'];
?>
<!doctype html>
<html lang="<?= Security::escape($locale) ?>" dir="<?= Security::escape(I18n::direction($locale)) ?>"
      data-saved-theme-preference="<?= Security::escape((string) ($user['theme_preference'] ?? '')) ?>"
      data-validation-messages="<?= Security::escape(json_encode(I18n::clientMessages($locale), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP)) ?>">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title><?= Security::escape((string) ($title ?? 'Admin')) ?> · Smart Living</title>
  <link rel="icon" href="<?= APP_URL ?>/public/img/smartliving-logo.svg" type="image/svg+xml">
  <script src="<?= APP_URL ?>/public/js/theme.js"></script>
  <link rel="stylesheet" href="<?= APP_URL ?>/public/css/style.css">
  <link rel="stylesheet" href="<?= APP_URL ?>/public/css/admin.css">
  <link rel="stylesheet" href="<?= APP_URL ?>/public/css/admin-forms.css">
  <link rel="stylesheet" href="<?= APP_URL ?>/public/css/features.css">
  <link rel="stylesheet" href="<?= APP_URL ?>/public/css/responsive.css">
  <link rel="stylesheet" href="<?= APP_URL ?>/public/css/user-module.css">
  <link rel="stylesheet" href="<?= APP_URL ?>/public/css/headers.css">
</head>
<body class="admin-body">
<aside class="admin-sidebar" id="adminSidebar">
  <a class="brand brand-light" href="<?= Url::route('admin/dashboard') ?>"><span class="brand-mark"><img src="<?= APP_URL ?>/public/img/smartliving-logo.svg" alt=""></span><span>Smart <strong>Living</strong></span></a>
  <nav>
    <a class="<?= str_contains($currentRoute,'admin/dashboard')?'active':'' ?>" href="<?= Url::route('admin/dashboard') ?>"><svg class="admin-nav-icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="8" height="8" rx="2"/><rect x="13" y="3" width="8" height="5" rx="2"/><rect x="13" y="10" width="8" height="11" rx="2"/><rect x="3" y="13" width="8" height="8" rx="2"/></svg><?= I18n::text('Dashboard', $locale) ?></a>
    <a class="<?= str_contains($currentRoute,'admin/posts')?'active':'' ?>" href="<?= Url::route('admin/posts') ?>"><svg class="admin-nav-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M7 3h7l5 5v13H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Z"/><path d="M14 3v6h6M9 13h7M9 17h7"/></svg><?= I18n::text('Manage Posts', $locale) ?></a>
    <a class="<?= str_contains($currentRoute,'admin/comments')?'active':'' ?>" href="<?= Url::route('admin/comments') ?>"><svg class="admin-nav-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M20 11.5a7.5 7.5 0 0 1-7.5 7.5H7l-4 2v-9.5A7.5 7.5 0 0 1 10.5 4H12"/><path d="M16 3h5v5M21 3l-7 7"/></svg><?= I18n::text('Manage Comments', $locale) ?></a>
    <a class="<?= (str_contains($currentRoute,'admin/users') || str_starts_with($currentRoute,'user/'))?'active':'' ?>" href="<?= Url::route('admin/users') ?>"><svg class="admin-nav-icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0M16 5.2a3.5 3.5 0 0 1 0 6.6M17 14a5.8 5.8 0 0 1 4.5 5.6"/></svg><?= I18n::text('Manage Users', $locale) ?></a>
    <a class="<?= str_contains($currentRoute,'admin/moderation')?'active':'' ?>" href="<?= Url::route('admin/moderation') ?>"><svg class="admin-nav-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m12 3 8 3v5c0 5-3.4 8.2-8 10-4.6-1.8-8-5-8-10V6l8-3Z"/><path d="m9 12 2 2 4-4"/></svg><?= I18n::text('Moderation', $locale) ?></a>
    <a class="<?= str_contains($currentRoute,'admin/reports')?'active':'' ?>" href="<?= Url::route('admin/reports') ?>"><svg class="admin-nav-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 21V4m0 1h13l-2.5 4L18 13H5"/></svg><?= I18n::text('Content Reports', $locale) ?></a>
  </nav>
  <div class="sidebar-bottom"><a href="<?= Url::route('forum/index') ?>"><?= I18n::text('View Website', $locale) ?></a><form method="post" action="<?= Url::route('auth/logout') ?>"><input type="hidden" name="csrf_token" value="<?= Security::csrfToken() ?>"><button type="submit"><?= I18n::text('Logout', $locale) ?></button></form></div>
</aside>
<div class="admin-shell">
<header class="admin-topbar">
  <div class="admin-topbar-start">
    <button class="admin-menu" type="button" aria-expanded="false" aria-controls="adminSidebar"
            aria-label="<?= Security::escape($t('Toggle admin navigation')) ?>">
      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
      <span><?= $t('Menu') ?></span>
    </button>
  </div>
  <div class="admin-topbar-actions">
    <form class="language-picker admin-language-picker" method="post" action="<?= Url::route('user/setLanguage') ?>">
      <input type="hidden" name="csrf_token" value="<?= Security::escape(Security::csrfToken()) ?>">
      <input type="hidden" name="return_to" value="admin">
      <label class="sr-only" for="admin-language"><?= I18n::text('Language', $locale) ?></label>
      <span class="admin-language-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"/></svg></span>
      <select id="admin-language" name="language" aria-label="<?= I18n::text('Language', $locale) ?>">
        <?php foreach ($languageNames as $code => $name): ?>
          <option value="<?= $code ?>" <?= $locale === $code ? 'selected' : '' ?>><?= $name ?></option>
        <?php endforeach; ?>
      </select>
    </form>
    <button class="theme-toggle admin-theme-toggle" type="button" data-theme-toggle
            data-theme-url="<?= Security::escape(Url::route('user/setTheme')) ?>"
            data-theme-csrf="<?= Security::escape(Security::csrfToken()) ?>"
            aria-label="<?= Security::escape($t('Theme preference: system. Activate to cycle themes.')) ?>"
            title="<?= Security::escape($t('Theme preference: system. Activate to cycle themes.')) ?>">
      <svg class="theme-icon theme-icon-sun" viewBox="0 0 24 24" aria-hidden="true">
        <circle cx="12" cy="12" r="4"/>
        <path d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42"/>
      </svg>
      <svg class="theme-icon theme-icon-moon" viewBox="0 0 24 24" aria-hidden="true">
        <path d="M20.5 15.5A8.5 8.5 0 0 1 8.5 3.5 8.5 8.5 0 1 0 20.5 15.5Z"/>
      </svg>
    </button>
    <div class="admin-identity">
      <div class="admin-identity-copy"><span><?= I18n::text('Administration', $locale) ?></span><strong><?= Security::escape($adminName) ?></strong></div>
      <span class="admin-avatar" aria-hidden="true"><?= Security::escape($adminInitial) ?></span>
    </div>
  </div>
</header>
<main class="admin-main">
<?php if (!empty($_SESSION['flash'])): ?><div class="flash <?= Security::escape($_SESSION['flash']['type']) ?>" role="status"><?= Security::escape($_SESSION['flash']['message']) ?></div><?php unset($_SESSION['flash']); endif; ?>

