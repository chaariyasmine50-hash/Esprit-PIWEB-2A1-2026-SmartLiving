<?php
// Front office - the warnings a citizen received from the forum moderators
// Expects: $warnings (ForumWarningModel[]), $csrfToken, $ban, $unreadWarnings
require_once __DIR__ . '/partials/helpers.php';
require_once __DIR__ . '/partials/forum_ui.php';
ob_start();
?>
<link rel="stylesheet" href="views/assets/css/modules.css">
<link rel="stylesheet" href="views/assets/css/forum.css">

<section class="page-head"><div class="container">
    <p class="crumbs"><a href="index.php?action=forum">Forum</a> / My warnings</p>
    <h1>My warnings</h1>
    <p>Messages sent to you by the forum moderators.</p>
</div></section>

<section class="block fm fm-page-pad"><div class="container m-narrow">
    <?php $alertErrors = []; require __DIR__ . '/partials/alerts.php'; ?>
    <?= fm_notices($ban, 0) ?>
    <div class="fm-head">
        <div><h2><?= count($warnings) ?> warning(s)</h2></div>
        <?php if ($unreadWarnings > 0): ?>
            <form method="POST" action="index.php?action=forum_warning_read">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>"><input type="hidden" name="id" value="0">
                <button type="submit" class="btn btn-outline btn-sm"><?= icon('check', 15) ?> Mark all as read</button>
            </form>
        <?php endif; ?>
    </div>
    <?php if (empty($warnings)): ?>
        <div class="fm-empty"><?= icon('check', 30) ?><h3>No warning</h3><p>Thank you for keeping the community friendly!</p></div>
    <?php else: ?>
        <ul class="fm-warnings">
            <?php foreach ($warnings as $w): ?>
                <li class="fm-warning<?= $w->isRead() ? '' : ' unread' ?>">
                    <span class="fm-warning-ico"><?= icon('alert', 20) ?></span>
                    <div>
                        <b>Warning from the moderators</b><?php if (!$w->isRead()): ?><span class="fm-new">New</span><?php endif; ?>
                        <p><?= e($w->getReason()) ?></p>
                        <small><?= e(date('d M Y · H:i', strtotime($w->getCreatedAt()))) ?><?= $w->getAdminName() !== '' ? ' · ' . e($w->getAdminName()) : '' ?></small>
                    </div>
                    <?php if (!$w->isRead()): ?>
                        <form method="POST" action="index.php?action=forum_warning_read">
                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>"><input type="hidden" name="id" value="<?= $w->getId() ?>">
                            <button type="submit" class="btn btn-outline btn-sm">Mark as read</button>
                        </form>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
    <p style="margin-top:20px"><a href="index.php?action=forum" class="fm-back">← Back to discussions</a></p>
</div></section>
<?php
$content = ob_get_clean();
$title = 'My warnings - Forum';
$activePage = 'forum';
require __DIR__ . '/layout.php';
