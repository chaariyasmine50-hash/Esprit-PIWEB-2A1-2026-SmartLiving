<?php
/**
 * views/layout.php
 * Global HTML layout for the FRONTOFFICE (citizens - role "user")
 * Expects: $title (string), $content (string, already generated/escaped)
 * Optional: $activePage (string)
 */
require_once __DIR__ . '/partials/helpers.php';

$isLogged   = !empty($_SESSION['user_id']);
$isAdmin    = ($_SESSION['role'] ?? '') === 'admin';
$activePage = $activePage ?? '';
$pageTitle = $title ?? 'Smart Living';
?>
<!DOCTYPE html>
<html lang="<?= e(I18n::locale()) ?>" dir="<?= e(I18n::direction()) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php if (!empty($titleIsUserContent)): ?>
        <title><?= e($pageTitle) ?></title>
    <?php else: ?>
        <title data-i18n-key="<?= e($pageTitle) ?>"><?= e(i18n_translate($pageTitle)) ?></title>
    <?php endif; ?>
    <link rel="icon" href="views/assets/img/logo.svg">
    <link rel="stylesheet" href="views/assets/css/style.css?v=<?= (int) filemtime(__DIR__ . '/assets/css/style.css') ?>">
    <?php if (!empty($includeIncidentMap)): ?>
        <link rel="stylesheet" href="views/assets/vendor/leaflet/leaflet.css">
        <script src="views/assets/vendor/leaflet/leaflet.js" defer></script>
        <script src="views/assets/js/incident-map.js?v=<?= (int) filemtime(__DIR__ . '/assets/js/incident-map.js') ?>" defer></script>
    <?php endif; ?>
    <script src="views/assets/js/i18n.js?v=<?= (int) filemtime(__DIR__ . '/assets/js/i18n.js') ?>" defer></script>
    <?php if ($isLogged && !$isAdmin): ?>
        <script src="views/assets/js/notifications.js?v=<?= (int) filemtime(__DIR__ . '/assets/js/notifications.js') ?>" defer></script>
    <?php endif; ?>
    <script src="views/assets/js/validation.js?v=<?= (int) filemtime(__DIR__ . '/assets/js/validation.js') ?>" defer></script>
</head>
<body>

<div class="topbar"><div class="container">
    <span><?= icon('pin', 13) ?> <?= i18n_text('Smart city platform for Tunisian municipalities') ?></span>
    <span><?= icon('mail', 13) ?> contact@smartliving.tn &nbsp;·&nbsp; <?= icon('phone', 13) ?> +216 71 000 000</span>
</div></div>

<header class="nav"><div class="container">
    <a href="index.php" class="brand"><img src="views/assets/img/logo.svg" width="42" height="42" alt="">Smart <span>Living</span></a>

    <nav class="menu">
        <?php if ($isLogged): ?>
            <a href="index.php?action=dashboard" class="<?= $activePage === 'dashboard' ? 'active' : '' ?>"><?= i18n_text('Home') ?></a>
            <a href="index.php?action=profile" class="<?= $activePage === 'profile' ? 'active' : '' ?>"><?= i18n_text('My profile') ?></a>
            <a href="index.php?action=incidents" class="<?= $activePage === 'incidents' ? 'active' : '' ?>"><?= i18n_text('My incidents') ?></a>
            <a href="index.php?action=incident_categories" class="<?= $activePage === 'categories' ? 'active' : '' ?>"><?= i18n_text('Incident categories') ?></a>
            <?php if ($isAdmin): ?>
                <a href="index.php?action=admin"><?= i18n_text('Admin panel') ?></a>
            <?php endif; ?>
        <?php endif; ?>
    </nav>

    <div class="nav-actions">
        <?php if ($isLogged && !$isAdmin): ?>
            <a class="notification-bell <?= $activePage === 'notifications' ? 'active' : '' ?>" href="index.php?action=notifications"
               aria-label="<?= e(i18n_translate('Notifications')) ?>"
               data-i18n-aria-label="Notifications"
               data-count-url="index.php?action=notification_unread_count">
                <?= icon('bell', 20) ?>
                <span class="notification-count" data-notification-count hidden></span>
            </a>
            <span class="notification-feedback" data-notification-status role="status" aria-live="polite"></span>
        <?php endif; ?>
        <label class="language-switcher">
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
        <?php if ($isLogged): ?>
            <a href="index.php?action=profile" class="user-chip">
                <span class="avatar"><?= e(strtoupper(mb_substr($_SESSION['username'] ?? '?', 0, 1))) ?></span>
                <span><?= e($_SESSION['username'] ?? '') ?></span>
            </a>
            <a href="index.php?action=logout" class="btn btn-outline btn-sm"><?= icon('logout', 16) ?> <?= i18n_text('Log out') ?></a>
        <?php else: ?>
            <a href="index.php?action=login" class="btn btn-outline btn-sm"><?= i18n_text('Log in') ?></a>
            <a href="index.php?action=register" class="btn btn-primary btn-sm"><?= i18n_text('Sign up') ?></a>
        <?php endif; ?>
    </div>
</div></header>

<main>
    <?= $content ?>
</main>

<footer class="site"><div class="container">
    <div class="cols">
        <div>
            <a href="index.php" class="brand" style="color:#fff"><img src="views/assets/img/logo.svg" width="34" height="34" alt="">Smart <span style="color:#5EEAD4">Living</span></a>
            <p style="margin-top:14px;max-width:320px"><?= i18n_text('A Smarter City, A Better Life. One platform where citizens, the municipality and local partners make the city cleaner and safer together.') ?></p>
            <div class="sdg"><span>SDG 11</span><span>SDG 9</span><span>SDG 13</span><span>SDG 8</span></div>
        </div>
        <div><h4><?= i18n_text('Platform') ?></h4><a href="index.php?action=dashboard"><?= i18n_text('Urban reporting') ?></a><a href="index.php?action=dashboard"><?= i18n_text('Green events') ?></a><a href="index.php?action=dashboard"><?= i18n_text('Community forum') ?></a><a href="index.php?action=dashboard"><?= i18n_text('Green rewards') ?></a></div>
        <div><h4><?= i18n_text('Account') ?></h4><a href="index.php?action=profile"><?= i18n_text('My profile') ?></a><a href="index.php?action=dashboard"><?= i18n_text('Complaints') ?></a><a href="index.php?action=dashboard"><?= i18n_text('Donations') ?></a></div>
        <div><h4><?= i18n_text('Contact') ?></h4><a href="#">contact@smartliving.tn</a><a href="#">+216 71 000 000</a><a href="#"><?= i18n_text('Tunis, Tunisia') ?></a></div>
    </div>
    <div class="bottom"><span><?= i18n_text('© 2026 Smart Living. All rights reserved.') ?></span><span><?= i18n_text('Esprit School of Engineering · PIWEB 2A') ?></span></div>
</div></footer>

<div hidden data-i18n-config="<?= e(json_encode(I18n::catalog(), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?: '{}') ?>"></div>
</body>
</html>
