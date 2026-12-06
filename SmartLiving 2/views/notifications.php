<?php
require_once __DIR__ . '/partials/helpers.php';
ob_start();
?>
<div class="urban-reporting-page urban-reporting-front">
<section class="page-head ur-page-hero">
    <div class="container">
        <p class="crumbs"><?= i18n_text('Urban Reporting / My incidents') ?></p>
        <h1><?= i18n_text('Notifications') ?></h1>
        <p><?= i18n_text('Status updates for your incident reports appear here.') ?></p>
</div>
</section>

<section class="block">
    <div class="container notification-page ur-notifications-page">
        <?php
        $alertErrors = $notificationError !== null ? [$notificationError] : [];
        require __DIR__ . '/partials/alerts.php';
        ?>

        <?php if ($notificationError === null && $notifications): ?>
            <div class="notification-list ur-notification-timeline">
                <?php foreach ($notifications as $notification): ?>
                    <?php $isUnread = $notification->getReadAt() === null; ?>
                    <article class="notification-card ur-notification-entry <?= $isUnread ? 'is-unread' : 'is-read' ?>">
                        <div class="notification-card-content">
                            <span class="notification-icon" aria-hidden="true"><?= icon($isUnread ? 'bell' : 'check', 20) ?></span>
                            <div class="notification-copy">
                                <div class="notification-title-row">
                                    <h2><?= i18n_text('Incident update') ?></h2>
                                    <?php if ($isUnread): ?><span class="notification-unread"><?= i18n_text('Unread') ?></span><?php endif; ?>
                                </div>
                                <p>
                                    <?= i18n_text('Your report :title has a new status:', ['title' => $notification->getIncidentTitle()]) ?>
                                    <strong><?= i18n_enum($notification->getStatus()) ?></strong>
                                </p>
                                <time><?= e($notification->getCreatedAt()) ?></time>
                            </div>
                        </div>
                        <div class="notification-actions">
                            <a class="btn btn-outline btn-sm"
                               href="index.php?action=incident_show&amp;id=<?= $notification->getIncidentId() ?>">
                                <?= i18n_text('View incident') ?>
                            </a>
                            <?php if ($isUnread): ?>
                                <form method="POST" action="index.php?action=notification_mark_read">
                                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                    <input type="hidden" name="id" value="<?= $notification->getId() ?>">
                                    <button type="submit" class="btn btn-light btn-sm"><?= i18n_text('Mark as read') ?></button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php elseif ($notificationError === null): ?>
            <div class="card notification-empty">
                <?= icon('bell', 24) ?>
                <h2><?= i18n_text('No notifications yet.') ?></h2>
                <p><?= i18n_text('You will see updates here when an administrator changes an incident status.') ?></p>
            </div>
        <?php endif; ?>
    </div>
</section>
 </div>
<?php
$content = ob_get_clean();
$title = 'Notifications';
$activePage = 'notifications';
require __DIR__ . '/layout.php';
