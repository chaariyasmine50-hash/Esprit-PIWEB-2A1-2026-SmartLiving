<?php
/**
 * views/layout_admin.php
 * Global HTML layout for the BACKOFFICE (role "admin" only).
 * Visually distinct from the frontoffice (dark sidebar, "Administration" label).
 * Expects: $title (string), $content (string), $activePage (string), $user (UserModel)
 */
require_once __DIR__ . '/partials/helpers.php';

$activePage = $activePage ?? '';
$pageTitle = $title ?? 'Admin';
$modules = [
    ['calendar', 'Green events'], ['chat', 'Forum'], ['gift', 'Rewards'],
    ['flag', 'Complaints'], ['heart', 'Donations'],
];
?>
<!DOCTYPE html>
<html lang="<?= e(I18n::locale()) ?>" dir="<?= e(I18n::direction()) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php if (!empty($titleIsUserContent)): ?>
        <title><?= e($pageTitle) ?></title>
    <?php else: ?>
        <title data-i18n-key="<?= e($pageTitle) ?>" data-i18n-suffix="Smart Living Admin"><?= e(i18n_translate($pageTitle)) ?> · <?= e(i18n_translate('Smart Living Admin')) ?></title>
    <?php endif; ?>
    <link rel="icon" href="views/assets/img/logo.svg">
    <link rel="stylesheet" href="views/assets/css/admin.css?v=<?= (int) filemtime(__DIR__ . '/assets/css/admin.css') ?>">
    <?php if (!empty($includeIncidentMap) || !empty($includeCityIncidentMap)): ?>
        <link rel="stylesheet" href="views/assets/vendor/leaflet/leaflet.css">
        <script src="views/assets/vendor/leaflet/leaflet.js" defer></script>
    <?php endif; ?>
    <?php if (!empty($includeIncidentMap)): ?>
        <script src="views/assets/js/incident-map.js?v=<?= (int) filemtime(__DIR__ . '/assets/js/incident-map.js') ?>" defer></script>
    <?php endif; ?>
    <?php if (!empty($includeCityIncidentMap)): ?>
        <script src="views/assets/js/city-incident-map.js?v=<?= (int) filemtime(__DIR__ . '/assets/js/city-incident-map.js') ?>" defer></script>
    <?php endif; ?>
    <script src="views/assets/js/i18n.js?v=<?= (int) filemtime(__DIR__ . '/assets/js/i18n.js') ?>" defer></script>
    <script src="views/assets/js/validation.js?v=<?= (int) filemtime(__DIR__ . '/assets/js/validation.js') ?>" defer></script>
</head>
<body class="<?= e($layoutBodyClass ?? '') ?>">

<aside class="side">
    <a href="index.php?action=admin" class="brand"><img src="views/assets/img/logo.svg" width="44" height="44" alt=""><div>Smart <span>Living</span><small><?= i18n_text('Administration') ?></small></div></a>

    <p class="label"><?= i18n_text('MAIN') ?></p>
    <a href="index.php?action=admin" class="item <?= $activePage === 'dashboard' ? 'on' : '' ?>"><?= icon('grid') ?> <?= i18n_text('Dashboard') ?></a>

    <p class="label"><?= i18n_text('SHARED') ?></p>
    <a href="index.php?action=admin_users" class="item <?= $activePage === 'users' ? 'on' : '' ?>"><?= icon('users') ?> <?= i18n_text('Users') ?></a>

    <p class="label"><?= i18n_text('MODULES') ?></p>
    <a href="index.php?action=admin_incidents" class="item <?= $activePage === 'incidents' ? 'on' : '' ?>"><?= icon('alert') ?> <?= i18n_text('Incident Management') ?></a>
    <a href="index.php?action=admin_incident_map" class="item <?= $activePage === 'incident-map' ? 'on' : '' ?>"><?= icon('pin') ?> <?= i18n_text('City Incident Map') ?></a>
    <a href="index.php?action=admin_analytics" class="item <?= $activePage === 'analytics' ? 'on' : '' ?>"><?= icon('chart') ?> <?= i18n_text('Urban Reporting Analytics') ?></a>
    <a href="index.php?action=admin_incident_categories" class="item <?= $activePage === 'categories' ? 'on' : '' ?>"><?= icon('tag') ?> <?= i18n_text('Incident categories') ?></a>
    <?php foreach ($modules as [$ic, $label]): ?>
        <span class="item disabled" title="<?= e(i18n_translate('Module in progress')) ?>"
              data-i18n-title="Module in progress"><?= icon($ic) ?> <?= i18n_text($label) ?><span class="count"><?= i18n_text('soon') ?></span></span>
    <?php endforeach; ?>

    <div class="foot">
        <a href="index.php?action=dashboard" class="item"><?= icon('home') ?> <?= i18n_text('View website') ?></a>
        <a href="index.php?action=logout" class="item"><?= icon('logout') ?> <?= i18n_text('Log out') ?></a>
    </div>
</aside>

<main>
    <div class="top">
        <form class="search" method="GET" action="index.php">
            <input type="hidden" name="action" value="admin_users">
            <?= icon('search', 18) ?>
            <input name="q" placeholder="<?= e(i18n_translate('Search users by name, username or email...')) ?>"
                   data-i18n-placeholder="Search users by name, username or email..." maxlength="100">
        </form>
        <div class="right">
            <span class="tag t-red"><?= i18n_text('BACKOFFICE') ?></span>
            <label class="language-switcher admin-language-switcher">
                <span class="sr-only"><?= i18n_text('Language') ?></span>
                <select data-language-switcher
                        data-csrf-token="<?= e($languageCsrfToken ?? '') ?>"
                        data-switch-url="index.php?action=set_language"
                        aria-label="<?= e(i18n_translate('Language')) ?>"
                        data-i18n-aria-label="Language">
                    <option value="en" <?= I18n::locale() === 'en' ? 'selected' : '' ?>>English</option>
                    <option value="fr" <?= I18n::locale() === 'fr' ? 'selected' : '' ?>>Français</option>
                    <option value="ar" <?= I18n::locale() === 'ar' ? 'selected' : '' ?>>العربية</option>
                </select>
            </label>
            <span class="language-switch-status" data-language-status
                  data-error-message="<?= e(i18n_translate('The language could not be changed. Please try again.')) ?>"
                  aria-live="polite"></span>
            <div class="me">
                <div class="av"><?= e(isset($user) && $user ? $user->getInitials() : 'AD') ?></div>
                <div><b><?= e(isset($user) && $user ? $user->getFullName() : ($_SESSION['username'] ?? '')) ?></b><small><?= i18n_text('Administrator') ?></small></div>
            </div>
        </div>
    </div>

    <div class="content">
        <?= $content ?>
    </div>
</main>

<div hidden data-i18n-config="<?= e(json_encode(I18n::catalog(), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?: '{}') ?>"></div>
</body>
</html>
