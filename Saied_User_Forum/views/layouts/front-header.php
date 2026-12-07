<?php
use Core\Auth;
use Core\I18n;
use Core\Security;
use Core\Url;
$user = Auth::user();
$csrf = Security::csrfToken();
$currentRoute = (string) ($_GET['route'] ?? 'forum/index');
$searchQuery = (string) ($_GET['q'] ?? '');
$isForumRoute = str_starts_with($currentRoute, 'forum/');
$isAdmin = $user !== null && Auth::isAdmin();
$unreadNotifications = $user ? (new \Models\Notification())->unreadCount((int) $user['id']) : 0;
$locale = I18n::locale();
$direction = I18n::direction($locale);
$languageNames = ['en' => 'English', 'fr' => 'Français', 'ar' => 'العربية'];
?>
<!doctype html>
<html lang="<?= Security::escape($locale) ?>" dir="<?= Security::escape($direction) ?>" data-saved-theme-preference="<?= Security::escape((string) ($user['theme_preference'] ?? '')) ?>" data-validation-messages="<?= Security::escape(json_encode(I18n::clientMessages($locale), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP)) ?>">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title><?= Security::escape((string) ($title ?? 'Smart Living')) ?></title>
  <link rel="icon" href="<?= APP_URL ?>/public/img/smartliving-logo.svg" type="image/svg+xml">
  <meta name="theme-color" content="#f8fafc">
  <script src="<?= APP_URL ?>/public/js/theme.js"></script>
  <link rel="stylesheet" href="<?= APP_URL ?>/public/css/style.css">
  <link rel="stylesheet" href="<?= APP_URL ?>/public/css/front.css">
  <link rel="stylesheet" href="<?= APP_URL ?>/public/css/features.css">
  <link rel="stylesheet" href="<?= APP_URL ?>/public/css/responsive.css">
  <link rel="stylesheet" href="<?= APP_URL ?>/public/css/user-module.css">
  <link rel="stylesheet" href="<?= APP_URL ?>/public/css/headers.css">
</head>
<body>
<header class="front-header">
  <nav class="navbar shell" aria-label="<?= Security::escape(I18n::text('Primary navigation', $locale)) ?>">
    <a class="brand" href="<?= Url::route('forum/index') ?>" aria-label="<?= Security::escape(I18n::text('Smart Living home', $locale)) ?>">
      <span class="brand-mark" aria-hidden="true">
        <svg viewBox="0 0 32 32" focusable="false"><path d="M5 26V13l6 3V9l6 4V5h10v21H5Zm3-2h3v-4H8v4Zm6 0h3v-5h-3v5Zm6 0h3v-5h-3v5Zm0-9h3v-3h-3v3Zm0-5h3V7h-3v3Z" fill="currentColor"/></svg>
      </span>
      <span class="brand-copy"><strong>Smart Living</strong><span><?= I18n::text('SMART CITY PLATFORM', $locale) ?></span></span>
    </a>
    <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="mainNav"
            aria-label="<?= Security::escape(I18n::text('Open navigation menu', $locale)) ?>"
            data-open-label="<?= Security::escape(I18n::text('Open navigation menu', $locale)) ?>"
            data-close-label="<?= Security::escape(I18n::text('Close navigation menu', $locale)) ?>">
      <span></span><span></span><span></span>
    </button>
    <div class="nav-links" id="mainNav">
      <a class="nav-link<?= $isForumRoute ? ' active' : '' ?>" href="<?= Url::route('forum/index') ?>">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v15H6.5A2.5 2.5 0 0 0 4 20.5v-15ZM4 20.5A2.5 2.5 0 0 1 6.5 18H20"/></svg><span><?= I18n::text('Community Forum', $locale) ?></span>
      </a>
      <?php if ($user): ?><a class="nav-link<?= $currentRoute === 'user/dashboard' ? ' active' : '' ?>" href="<?= Url::route('user/dashboard') ?>"><span><?= I18n::text('My Smart Living', $locale) ?></span></a><?php endif; ?>
      <a class="nav-link" href="<?= Url::route('forum/index', 'discussions') ?>">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5h16v11H9l-5 4V5Zm4 4h8m-8 4h5"/></svg><span><?= I18n::text('Discussions', $locale) ?></span>
      </a>
      <form class="nav-search" method="get" action="<?= Url::asset('index.php') ?>" role="search">
        <input type="hidden" name="route" value="forum/index">
        <label class="sr-only" for="nav-search-input"><?= I18n::text('Search discussions', $locale) ?></label>
        <input id="nav-search-input" type="search" name="q" value="<?= Security::escape($searchQuery) ?>" placeholder="<?= I18n::text('Search discussions', $locale) ?>">
        <button type="submit" aria-label="<?= I18n::text('Submit search', $locale) ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 5 5"/></svg></button>
      </form>
      <?php if (!$user): ?>
        <div class="mobile-auth-links">
          <a href="<?= Url::route('auth/login') ?>"><?= I18n::text('Login', $locale) ?></a>
          <a href="<?= Url::route('auth/register') ?>"><?= I18n::text('Create an account', $locale) ?></a>
        </div>
      <?php endif; ?>
    </div>
    <div class="nav-actions">
      <button class="theme-toggle" type="button" data-theme-toggle<?= $user ? ' data-theme-url="' . Security::escape(Url::route('user/setTheme')) . '" data-theme-csrf="' . Security::escape($csrf) . '"' : '' ?> aria-label="<?= Security::escape(I18n::text('Theme preference: system. Activate to cycle themes.', $locale)) ?>" title="<?= Security::escape(I18n::text('Theme preference: system. Activate to cycle themes.', $locale)) ?>">
        <svg class="theme-icon theme-icon-sun" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42"/></svg>
        <svg class="theme-icon theme-icon-moon" viewBox="0 0 24 24" aria-hidden="true"><path d="M20.5 15.5A8.5 8.5 0 0 1 8.5 3.5 8.5 8.5 0 1 0 20.5 15.5Z"/></svg>
      </button>
      <?php if ($user): ?>
        <form class="language-picker" method="post" action="<?= Url::route('user/setLanguage') ?>">
          <input type="hidden" name="csrf_token" value="<?= Security::escape($csrf) ?>">
          <label class="sr-only" for="site-language"><?= I18n::text('Language', $locale) ?></label>
          <select id="site-language" name="language" aria-label="<?= I18n::text('Language', $locale) ?>">
            <?php foreach ($languageNames as $code => $name): ?><option value="<?= $code ?>" <?= $locale === $code ? 'selected' : '' ?>><?= $name ?></option><?php endforeach; ?>
          </select>
        </form>
      <?php else: ?>
        <form class="language-picker" method="get" action="<?= Url::asset('index.php') ?>">
          <input type="hidden" name="route" value="forum/index">
          <label class="sr-only" for="site-language"><?= I18n::text('Language', $locale) ?></label>
          <select id="site-language" name="lang" aria-label="<?= I18n::text('Language', $locale) ?>">
            <?php foreach ($languageNames as $code => $name): ?><option value="<?= $code ?>" <?= $locale === $code ? 'selected' : '' ?>><?= $name ?></option><?php endforeach; ?>
          </select>
        </form>
      <?php endif; ?>
      <?php if ($user): ?>
        <a class="notification-link" href="<?= Url::route('notification/index') ?>" aria-label="<?= $unreadNotifications > 0 ? $unreadNotifications . ' ' . I18n::text('Notifications', $locale) : I18n::text('Notifications', $locale) ?>" title="<?= I18n::text('Notifications', $locale) ?>">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9Zm-8 12h4"/></svg>
          <?php if ($unreadNotifications > 0): ?><span class="notification-count"><?= $unreadNotifications > 99 ? '99+' : $unreadNotifications ?></span><?php endif; ?>
        </a>
        <div class="profile-menu">
          <button class="profile-toggle" type="button" data-profile-toggle aria-expanded="false" aria-controls="profileDropdown" aria-label="<?= Security::escape(I18n::text('Open profile menu for', $locale) . ' ' . $user['name']) ?>">
            <span class="profile-avatar" aria-hidden="true"><?php if (!empty($user['profile_image_path'])): ?><img src="<?= APP_URL ?>/public/<?= Security::escape($user['profile_image_path']) ?>" alt=""><?php else: ?><?= Security::escape(mb_strtoupper(mb_substr($user['name'], 0, 1))) ?><?php endif; ?></span>
            <span class="profile-name"><?= Security::escape($user['name']) ?></span>
            <svg class="profile-chevron" viewBox="0 0 24 24" aria-hidden="true"><path d="m7 10 5 5 5-5"/></svg>
          </button>
          <div class="profile-dropdown" id="profileDropdown" hidden>
            <a href="<?= Url::route('user/dashboard') ?>"><?= I18n::text('My Smart Living', $locale) ?></a>
            <a href="<?= Url::route('user/profile') ?>"><?= I18n::text('My account', $locale) ?></a>
            <a href="<?= Url::route('forum/saved') ?>"><?= I18n::text('Saved discussions', $locale) ?></a>
            <a href="<?= Url::route('notification/index') ?>"><?= I18n::text('Notifications', $locale) ?><?= $unreadNotifications > 0 ? ' (' . $unreadNotifications . ')' : '' ?></a>
            <?php if ($isAdmin): ?>
              <span class="dropdown-divider" aria-hidden="true"></span>
              <a href="<?= Url::route('admin/dashboard') ?>"><?= I18n::text('Admin Dashboard', $locale) ?></a>
              <a href="<?= Url::route('admin/users') ?>"><?= I18n::text('Manage Users', $locale) ?></a>
              <a href="<?= Url::route('admin/moderation') ?>"><?= I18n::text('Moderation', $locale) ?></a>
              <a href="<?= Url::route('admin/reports') ?>"><?= I18n::text('Content Reports', $locale) ?></a>
            <?php endif; ?>
            <form method="post" action="<?= Url::route('auth/logout') ?>">
              <input type="hidden" name="csrf_token" value="<?= Security::escape($csrf) ?>">
              <button type="submit"><?= I18n::text('Logout', $locale) ?></button>
            </form>
          </div>
        </div>
      <?php else: ?>
        <a class="nav-login" href="<?= Url::route('auth/login') ?>"><?= I18n::text('Login', $locale) ?></a>
        <a class="btn btn-primary btn-small nav-register" href="<?= Url::route('auth/register') ?>"><?= I18n::text('Register', $locale) ?></a>
      <?php endif; ?>
    </div>
  </nav>
</header>
<?php if (!empty($_SESSION['flash'])): ?>
  <div class="shell flash <?= Security::escape($_SESSION['flash']['type']) ?>" role="status">
    <?= Security::escape($_SESSION['flash']['message']) ?>
  </div>
  <?php unset($_SESSION['flash']); ?>
<?php endif; ?>

