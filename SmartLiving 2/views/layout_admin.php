<?php

require_once __DIR__ . '/partials/helpers.php';
require_once __DIR__ . '/partials/i18n.php';

$activePage = $activePage ?? '';
$sideModules = [
    'URBAN REPORTING' => [['admin_incidents', 'incidents', 'alert', 'Incident Management'], ['admin_incident_map', 'incident-map', 'pin', 'City Incident Map'],
                          ['admin_analytics', 'analytics', 'chart', 'Urban Reporting Analytics'], ['admin_incident_categories', 'categories', 'tag', 'Incident categories']],
    'GREEN EVENTS'    => [['admin_events', 'events', 'calendar', 'Green events']],
    'FORUM'           => [['admin_forum', 'forum', 'chat', 'Forum']],
    'GREEN REWARDS'   => [['admin_packs', 'packs', 'grid', 'Reward packs'], ['admin_rewards', 'rewards', 'gift', 'Rewards']],
    'COMPLAINTS'      => [['admin_complaints', 'complaints', 'flag', 'Complaints']],
    'DONATIONS'       => [['admin_campaigns', 'campaigns', 'heart', 'Campaigns']],
];
ob_start(); // the whole page is translated at the end (translate_html)
?>
<!DOCTYPE html>
<html lang="<?= current_lang() ?>" dir="<?= is_rtl() ? 'rtl' : 'ltr' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title ?? 'Admin') ?> · Smart Living Admin</title>
    <link rel="icon" href="views/assets/img/logo.svg">
    <link rel="stylesheet" href="views/assets/css/admin.css">
    <link rel="stylesheet" href="views/assets/css/urban_reporting_admin.css">
    <?php if (!empty($includeIncidentMap) || !empty($includeCityIncidentMap)): ?>
        <link rel="stylesheet" href="views/assets/vendor/leaflet/leaflet.css">
        <script src="views/assets/vendor/leaflet/leaflet.js" defer></script>
    <?php endif; ?>
    <script src="views/assets/js/sl-i18n.js" defer></script>
    <?php if (!empty($includeIncidentMap)): ?><script src="views/assets/js/incident-map.js" defer></script><?php endif; ?>
    <?php if (!empty($includeCityIncidentMap)): ?><script src="views/assets/js/city-incident-map.js" defer></script><?php endif; ?>
    <?php if (is_rtl()): ?><link rel="stylesheet" href="views/assets/css/rtl.css"><?php endif; ?>
    <script src="views/assets/js/validation.js" defer></script>
</head>
<body class="<?= e($layoutBodyClass ?? '') ?>">

<aside class="side">
    <a href="index.php?action=admin" class="brand"><img src="views/assets/img/logo.svg" width="44" height="44" alt=""><div>Smart <span>Living</span><small>Administration</small></div></a>

    <p class="label">MAIN</p>
    <a href="index.php?action=admin" class="item <?= $activePage === 'dashboard' ? 'on' : '' ?>"><?= icon('grid') ?> Dashboard</a>

    <p class="label">SHARED</p>
    <a href="index.php?action=admin_users" class="item <?= $activePage === 'users' ? 'on' : '' ?>"><?= icon('users') ?> Users</a>

    <?php foreach ($sideModules as $section => $items): ?>
        <p class="label"><?= e($section) ?></p>
        <?php foreach ($items as [$route, $key, $ic, $label]): ?>
            <a href="index.php?action=<?= $route ?>" class="item <?= $activePage === $key ? 'on' : '' ?>"><?= icon($ic) ?> <?= e($label) ?></a>
        <?php endforeach; ?>
    <?php endforeach; ?>

    <div class="foot">
        <a href="index.php?action=dashboard" class="item"><?= icon('home') ?> View website</a>
        <a href="index.php?action=logout" class="item"><?= icon('logout') ?> Log out</a>
    </div>
</aside>

<main>
    <div class="top">
        <form class="search" method="GET" action="index.php">
            <input type="hidden" name="action" value="admin_users">
            <?= icon('search', 18) ?>
            <input name="q" placeholder="Search users by name, username or email..." maxlength="100">
        </form>
        <div class="right">
            <span class="lang-switch admin" aria-label="Language">
                <?php foreach (SL_LANGUAGES as $code => $label): ?>
                    <a href="<?= e(lang_url($code)) ?>" class="<?= current_lang() === $code ? 'on' : '' ?>" lang="<?= $code ?>"><?= $code === 'ar' ? 'عربي' : strtoupper($code) ?></a>
                <?php endforeach; ?>
            </span>
            <span class="tag t-red">BACKOFFICE</span>
            <div class="me">
                <div class="av"><?= e(isset($user) && $user ? $user->getInitials() : 'AD') ?></div>
                <div><b><?= e(isset($user) && $user ? $user->getFullName() : ($_SESSION['username'] ?? '')) ?></b><small>Administrator</small></div>
            </div>
        </div>
    </div>

    <div class="content">
        <?= $content ?>
    </div>
</main>

<?php require __DIR__ . '/partials/js_i18n.php'; ?>
</body>
</html>
<?php
echo translate_html(ob_get_clean());
