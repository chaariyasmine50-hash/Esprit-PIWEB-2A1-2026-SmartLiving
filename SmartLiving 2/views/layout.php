<?php

require_once __DIR__ . '/partials/helpers.php';
require_once __DIR__ . '/partials/i18n.php';

$isLogged   = !empty($_SESSION['user_id']);
$isAdmin    = ($_SESSION['role'] ?? '') === 'admin';
$activePage = $activePage ?? '';
$navItems = [
    ['dashboard', 'dashboard', 'Home'],
    ['incidents', 'incidents', 'Reporting'],
    ['events', 'events', 'Events'],
    ['forum', 'forum', 'Forum'],
    ['rewards', 'rewards', 'Rewards'],
    ['complaints', 'complaints', 'Complaints'],
    ['campaigns', 'campaigns', 'Donations'],
];
$assistantToken = isset($authController) ? $authController->getCsrfToken() : '';

ob_start(); // the whole page is translated at the end (translate_html)
?>
<!DOCTYPE html>
<html lang="<?= current_lang() ?>" dir="<?= is_rtl() ? 'rtl' : 'ltr' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title ?? 'Smart Living') ?></title>
    <link rel="icon" href="views/assets/img/logo.svg">
    <link rel="stylesheet" href="views/assets/css/style.css">
    <link rel="stylesheet" href="views/assets/css/assistant.css">
    <?php if (is_rtl()): ?><link rel="stylesheet" href="views/assets/css/rtl.css"><?php endif; ?>
    <link rel="stylesheet" href="views/assets/css/urban_reporting.css">
    <?php if (!empty($includeIncidentMap)): ?><link rel="stylesheet" href="views/assets/vendor/leaflet/leaflet.css"><?php endif; ?>
    <script src="views/assets/js/sl-i18n.js" defer></script>
    <?php if (!empty($includeIncidentMap)): ?>
        <script src="views/assets/vendor/leaflet/leaflet.js" defer></script>
        <script src="views/assets/js/incident-map.js" defer></script>
    <?php endif; ?>
    <?php if ($isLogged && !$isAdmin): ?><script src="views/assets/js/notifications.js" defer></script><?php endif; ?>
    <script src="views/assets/js/validation.js" defer></script>
    <script src="views/assets/js/assistant.js" defer></script>
</head>
<body>

<div class="topbar"><div class="container">
    <span><?= icon('pin', 13) ?> Smart city platform for Tunisian municipalities</span>
    <span class="topbar-right">
        <span class="hide-sm"><?= icon('mail', 13) ?> contact@smartliving.tn</span>
        <span class="lang-switch" aria-label="Language">
            <?php foreach (SL_LANGUAGES as $code => $label): ?>
                <a href="<?= e(lang_url($code)) ?>" class="<?= current_lang() === $code ? 'on' : '' ?>" lang="<?= $code ?>" hreflang="<?= $code ?>"><?= $code === 'ar' ? 'عربي' : strtoupper($code) ?></a>
            <?php endforeach; ?>
        </span>
    </span>
</div></div>

<header class="nav"><div class="container">
    <a href="index.php" class="brand"><img src="views/assets/img/logo.svg" width="42" height="42" alt="">Smart <span>Living</span></a>

    <nav class="menu">
        <?php if ($isLogged): ?>
            <?php foreach ($navItems as [$route, $key, $label]): ?>
                <a href="index.php?action=<?= $route ?>" class="<?= $activePage === $key ? 'active' : '' ?>"><?= e($label) ?></a>
            <?php endforeach; ?>
            <?php if ($isAdmin): ?>
                <a href="index.php?action=admin">Admin panel</a>
            <?php endif; ?>
        <?php endif; ?>
    </nav>

    <div class="nav-actions">
        <?php if ($isLogged && !$isAdmin): ?>
            <a class="notification-bell <?= $activePage === 'notifications' ? 'active' : '' ?>" href="index.php?action=notifications"
               aria-label="Notifications" title="Notifications" data-count-url="index.php?action=notification_unread_count">
                <?= icon('bell', 20) ?>
                <span class="notification-count" data-notification-count hidden></span>
            </a>
            <span class="notification-feedback" data-notification-status role="status" aria-live="polite"></span>
        <?php endif; ?>
        <?php if ($isLogged): ?>
            <a href="index.php?action=profile" class="user-chip <?= $activePage === 'profile' ? 'active' : '' ?>" title="My profile">
                <span class="avatar"><?= e(strtoupper(mb_substr($_SESSION['username'] ?? '?', 0, 1))) ?></span>
                <span><?= e($_SESSION['username'] ?? '') ?></span>
            </a>
            <a href="index.php?action=logout" class="btn btn-outline btn-sm"><?= icon('logout', 16) ?> Log out</a>
        <?php else: ?>
            <a href="index.php?action=login" class="btn btn-outline btn-sm">Log in</a>
            <a href="index.php?action=register" class="btn btn-primary btn-sm">Sign up</a>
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
            <p style="margin-top:14px;max-width:320px">A Smarter City, A Better Life. One platform where citizens, the municipality and local partners make the city cleaner and safer together.</p>
            <div class="sdg"><span>SDG 11</span><span>SDG 9</span><span>SDG 13</span><span>SDG 8</span></div>
        </div>
        <div><h4>Platform</h4><a href="index.php?action=incidents">Urban reporting</a><a href="index.php?action=events">Green events</a><a href="index.php?action=forum">Community forum</a><a href="index.php?action=rewards">Green rewards</a></div>
        <div><h4>Account</h4><a href="index.php?action=profile">My profile</a><a href="index.php?action=complaints">Complaints</a><a href="index.php?action=campaigns">Donations</a></div>
        <div><h4>Contact</h4><a href="#">contact@smartliving.tn</a><a href="#">+216 71 000 000</a><a href="#">Tunis, Tunisia</a></div>
    </div>
    <div class="bottom"><span>© 2026 Smart Living. All rights reserved.</span><span>Esprit School of Engineering · PIWEB 2A</span></div>
</div></footer>

<!-- Smart assistant (rule-based, works without internet; see controllers/AssistantController.php) -->
<div class="sa" id="sa" data-csrf="<?= e($assistantToken) ?>" data-lang="<?= current_lang() ?>">
    <button type="button" class="sa-fab" id="sa-open" aria-controls="sa-panel" aria-expanded="false" title="Smart assistant">
        <?= icon('chat', 26) ?><span class="sa-dot"></span>
    </button>
    <section class="sa-panel" id="sa-panel" role="dialog" aria-label="Smart assistant" hidden>
        <header class="sa-head">
            <span class="sa-av"><?= icon('cpu', 20) ?></span>
            <div><b>Smart assistant</b><small>Online · answers in English, French and Arabic</small></div>
            <button type="button" class="sa-x" id="sa-close" aria-label="Close"><?= icon('x', 18) ?></button>
        </header>
        <div class="sa-body" id="sa-body" aria-live="polite">
            <div class="sa-msg bot"><p>Hello! I am the Smart Living assistant. Ask me about your green points, events, reports, complaints or donations.</p></div>
        </div>
        <div class="sa-chips" id="sa-chips">
            <button type="button" data-q="How many points do I have?">My points</button>
            <button type="button" data-q="What are the next events?">Next events</button>
            <button type="button" data-q="How do I report a problem?">Report a problem</button>
            <button type="button" data-q="Help">Help</button>
        </div>
        <form class="sa-form" id="sa-form" autocomplete="off">
            <label class="sr-only" for="sa-input">Your question</label>
            <input id="sa-input" maxlength="300" placeholder="Ask me anything…">
            <button type="submit" aria-label="Send"><?= icon('arrow', 18) ?></button>
        </form>
    </section>
</div>

<?php require __DIR__ . '/partials/js_i18n.php'; ?>
</body>
</html>
<?php
echo translate_html(ob_get_clean());
