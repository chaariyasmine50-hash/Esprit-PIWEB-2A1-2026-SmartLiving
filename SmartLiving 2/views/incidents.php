<?php
require_once __DIR__ . '/partials/helpers.php';
ob_start();
?>
<div class="urban-reporting-page urban-reporting-front">
    <section class="page-head ur-page-hero">
        <div class="container">
            <p class="crumbs"><?= i18n_text('Home / Urban Reporting') ?></p>
            <h1><?= i18n_text('My incidents') ?></h1>
            <p><?= i18n_text('Report an issue in your city and follow its progress.') ?></p>
            <a href="index.php?action=incident_create" class="btn btn-primary ur-hero-action">
                <?= icon('plus', 18) ?> <?= i18n_text('Report an issue') ?>
            </a>
        </div>
    </section>

    <section class="block ur-incidents-page">
        <div class="container">
            <?php $alertErrors = []; require __DIR__ . '/partials/alerts.php'; ?>
            <div class="ur-section-heading">
                <div>
                    <span class="eyebrow"><?= i18n_text('Urban reporting') ?></span>
                    <h2><?= i18n_text('Your reports') ?></h2>
                </div>
                <span class="ur-record-count"><?= count($incidents) ?></span>
            </div>

            <?php if (!$incidents): ?>
                <div class="ur-empty-state">
                    <span class="ur-empty-icon" aria-hidden="true"><?= icon('alert', 30) ?></span>
                    <h3><?= i18n_text('No incidents yet') ?></h3>
                    <p><?= i18n_text('Create your first report to let the municipality know about a local issue.') ?></p>
                    <a href="index.php?action=incident_create" class="btn btn-primary">
                        <?= icon('plus', 18) ?> <?= i18n_text('Create an incident') ?>
                    </a>
                </div>
            <?php else: ?>
                <div class="ur-incident-grid">
                    <?php foreach ($incidents as $record):
                        $incident = $record['incident'];
                        $statusClass = match ($incident->getStatus()) {
                            'RESOLVED' => 't-green',
                            'REJECTED' => 't-red',
                            'IN_PROGRESS' => 't-blue',
                            default => 't-orange',
                        };
                        $priorityClass = match ($incident->getPriority()) {
                            'HIGH' => 'ur-priority-high',
                            'MEDIUM' => 'ur-priority-medium',
                            'LOW' => 'ur-priority-low',
                            default => 'ur-priority-unassigned',
                        };
                    ?>
                        <article class="ur-incident-card">
                            <div class="ur-incident-card-top">
                                <span class="ur-incident-reference"><?= i18n_text('Incident #') ?><?= $incident->getId() ?></span>
                                <div class="ur-incident-badges">
                                    <span class="tag <?= e($statusClass) ?>"><?= i18n_enum($incident->getStatus()) ?></span>
                                    <span class="ur-priority-badge <?= e($priorityClass) ?>">
                                        <?= $incident->getPriority() !== null ? i18n_enum($incident->getPriority()) : i18n_text('Not assigned') ?>
                                    </span>
                                </div>
                            </div>
                            <div class="ur-incident-card-title">
                                <span class="ur-incident-icon" aria-hidden="true"><?= icon('alert', 21) ?></span>
                                <h3><?= e($incident->getTitle()) ?></h3>
                            </div>
                            <p class="ur-incident-description"><?= e(mb_strimwidth($incident->getDescription() ?? '', 0, 180, '…', 'UTF-8')) ?></p>
                            <div class="ur-incident-card-meta">
                                <span><?= icon('tag', 15) ?> <b><?php if (is_string($record['categoryName'] ?? null)): ?><?= e($record['categoryName']) ?><?php else: ?><?= i18n_text('Uncategorized') ?><?php endif; ?></b></span>
                                <span><?= icon('pin', 15) ?> <?php if ($incident->getLocation() !== null && $incident->getLocation() !== ''): ?><?= e($incident->getLocation()) ?><?php else: ?><?= i18n_text('No location') ?><?php endif; ?></span>
                                <span><?= icon('clock', 15) ?> <?= i18n_text('Submitted:') ?> <?= e($incident->getCreatedAt()) ?></span>
                            </div>
                            <div class="ur-incident-card-actions">
                                <a class="btn btn-primary btn-sm" href="index.php?action=incident_show&amp;id=<?= $incident->getId() ?>">
                                    <?= i18n_text('Details') ?> <?= icon('arrow', 15) ?>
                                </a>
                                <?php if ($incident->getStatus() === 'SUBMITTED'): ?>
                                    <a class="btn btn-light btn-sm" href="index.php?action=incident_edit&amp;id=<?= $incident->getId() ?>"><?= i18n_text('Edit') ?></a>
                                    <form method="POST" action="index.php?action=incident_delete"
                                          data-confirm="<?= e(i18n_translate('Delete this submitted incident?')) ?>"
                                          data-i18n-confirm="Delete this submitted incident?">
                                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                        <input type="hidden" name="id" value="<?= $incident->getId() ?>">
                                        <button class="btn btn-danger btn-sm" type="submit"><?= i18n_text('Delete') ?></button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>
</div>
<?php
$content = ob_get_clean();
$title = 'My incidents';
$activePage = 'incidents';
require __DIR__ . '/layout.php';
