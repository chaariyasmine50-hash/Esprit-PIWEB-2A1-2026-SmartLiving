<?php
require_once __DIR__ . '/partials/helpers.php';
ob_start();
$statusClass = match ($incident->getStatus()) {
    'RESOLVED' => 't-green',
    'REJECTED' => 't-red',
    'IN_PROGRESS' => 't-blue',
    default => 't-orange',
};
$priorityValue = in_array($incident->getPriority(), IncidentController::PRIORITIES, true)
    ? $incident->getPriority()
    : 'LOW';
$priorityClass = match ($incident->getPriority()) {
    'HIGH' => 'ur-priority-high',
    'MEDIUM' => 'ur-priority-medium',
    'LOW' => 'ur-priority-low',
    default => 'ur-priority-unassigned',
};
$allowedNextStatuses = match ($incident->getStatus()) {
    'SUBMITTED' => ['SUBMITTED', 'IN_PROGRESS', 'REJECTED'],
    'IN_PROGRESS' => ['IN_PROGRESS', 'RESOLVED', 'REJECTED'],
    'RESOLVED', 'REJECTED' => [$incident->getStatus()],
    default => [$incident->getStatus()],
};
$latitude = $incident->getLatitude();
$longitude = $incident->getLongitude();
$hasMapCoordinates = $latitude !== null && $longitude !== null
    && is_finite($latitude) && is_finite($longitude)
    && $latitude >= -90 && $latitude <= 90
    && $longitude >= -180 && $longitude <= 180;
$directionsUrl = $isAdmin && $hasMapCoordinates
    ? 'https://www.google.com/maps/dir/?api=1&destination='
        . rawurlencode(
            number_format($latitude, 7, '.', '') . ','
                . number_format($longitude, 7, '.', '')
        )
    : null;
?>
<div class="urban-reporting-page <?= $isAdmin ? 'urban-reporting-admin' : 'urban-reporting-front urban-reporting-incident-detail' ?>">
<section class="page-head ur-page-hero ur-detail-hero"><div class="container">
    <p class="crumbs"><?= i18n_text($isAdmin ? 'Admin / Incident Management' : 'Urban Reporting / My incidents') ?></p>
    <h1><?= e($incident->getTitle()) ?></h1>
    <p><?= i18n_text('Incident #') ?><?= $incident->getId() ?> · <?php if (is_string($record['categoryName'] ?? null)): ?><?= e($record['categoryName']) ?><?php else: ?><?= i18n_text('Uncategorized') ?><?php endif; ?></p>
    <div class="ur-detail-hero-badges">
        <span class="tag <?= e($statusClass) ?>"><?= i18n_enum($incident->getStatus()) ?></span>
        <span class="ur-priority-badge <?= e($priorityClass) ?>">
            <?= i18n_text('Priority') ?>: <?= $incident->getPriority() !== null ? i18n_enum($incident->getPriority()) : i18n_text('Not assigned') ?>
        </span>
    </div>
</div></section>

<section class="block ur-detail-page"><div class="container incident-detail-layout ur-detail-layout">
    <?php $alertErrors = []; require __DIR__ . '/partials/alerts.php'; ?>
    <article class="card incident-detail ur-detail-body">
        <div class="incident-title-row">
            <h2><?= i18n_text('Report details') ?></h2>
        </div>
        <p class="incident-description"><?= nl2br(e($incident->getDescription() ?? '')) ?></p>
        <dl class="incident-facts">
            <div><dt><?= i18n_text('Category') ?></dt><dd><?php if (is_string($record['categoryName'] ?? null)): ?><?= e($record['categoryName']) ?><?php else: ?><?= i18n_text('Uncategorized') ?><?php endif; ?></dd></div>
            <div><dt><?= i18n_text('Location') ?></dt><dd><?php if ($incident->getLocation() !== null && $incident->getLocation() !== ''): ?><?= e($incident->getLocation()) ?><?php else: ?><?= i18n_text('Not provided') ?><?php endif; ?></dd></div>
            <div><dt><?= i18n_text('Coordinates') ?></dt><dd>
                <?= $incident->getLatitude() === null || $incident->getLongitude() === null
                    ? i18n_text('Not provided')
                    : e($incident->getLatitude() . ', ' . $incident->getLongitude()) ?>
            </dd></div>
            <div><dt><?= i18n_text('Submission date') ?></dt><dd><?= e($incident->getCreatedAt()) ?></dd></div>
            <div><dt><?= i18n_text('Citizen') ?></dt><dd><?= e($record['citizenName']) ?><?= $record['username'] !== '' ? ' (@' . e($record['username']) . ')' : '' ?></dd></div>
            <div><dt><?= i18n_text('Priority') ?></dt><dd><?= $incident->getPriority() !== null ? i18n_enum($incident->getPriority()) : i18n_text('Not assigned') ?></dd></div>
        </dl>

        <section class="incident-location-block" aria-labelledby="incident-map-detail-heading">
            <h3 id="incident-map-detail-heading"><?= i18n_text('Incident map location') ?></h3>
            <?php if ($hasMapCoordinates): ?>
                <p class="incident-map-note"><?= i18n_text('Written address:') ?> <?= $incident->getLocation() !== null && $incident->getLocation() !== '' ? e($incident->getLocation()) : i18n_text('Not provided') ?></p>
                <div id="incident-detail-map" class="incident-detail-map"
                     data-lat="<?= e(number_format($latitude, 7, '.', '')) ?>"
                     data-lng="<?= e(number_format($longitude, 7, '.', '')) ?>"
                     role="region" aria-label="<?= e(i18n_translate('Map showing the incident location')) ?>"
                     data-i18n-aria-label="Map showing the incident location"></div>
                <?php if ($directionsUrl !== null): ?>
                    <a class="btn btn-primary incident-directions"
                       href="<?= e($directionsUrl) ?>"
                       target="_blank" rel="noopener noreferrer">
                        <span aria-hidden="true">🧭</span> <?= i18n_text('Get Directions') ?>
                    </a>
                <?php endif; ?>
            <?php else: ?>
                <p class="incident-map-unavailable"><?= i18n_text('No map location is available for this incident because it has no valid saved coordinates.') ?></p>
            <?php endif; ?>
        </section>

        <?php if ($incident->getPhoto()): ?>
            <div class="incident-photo">
                <h3><?= i18n_text('Attached photo') ?></h3>
                <a href="index.php?action=incident_photo&amp;id=<?= $incident->getId() ?>" target="_blank" rel="noopener">
                    <img src="index.php?action=incident_photo&amp;id=<?= $incident->getId() ?>" alt="<?= e(i18n_translate('Photo attached to this incident')) ?>"
                         data-i18n-alt="Photo attached to this incident">
                </a>
            </div>
        <?php endif; ?>

        <div class="form-actions ur-detail-actions">
            <a href="<?= $isAdmin ? 'index.php?action=admin_incidents' : 'index.php?action=incidents' ?>" class="btn btn-light"><?= i18n_text('Back to list') ?></a>
            <?php if ($canEdit): ?>
                <a href="index.php?action=incident_edit&amp;id=<?= $incident->getId() ?>" class="btn btn-outline"><?= i18n_text('Edit report') ?></a>
                <form method="POST" action="index.php?action=incident_delete"
                      data-confirm="<?= e(i18n_translate('Delete this submitted incident?')) ?>"
                      data-i18n-confirm="Delete this submitted incident?">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <input type="hidden" name="id" value="<?= $incident->getId() ?>">
                    <button class="btn btn-danger" type="submit"><?= i18n_text('Delete report') ?></button>
                </form>
            <?php endif; ?>
        </div>
    </article>

    <?php if ($isAdmin): ?>
        <aside class="card ur-detail-manage">
            <h3><?= i18n_text('Manage incident') ?></h3>
            <p class="sub"><?= i18n_text('Status transitions are validated by the server.') ?></p>
            <form method="POST" action="index.php?action=admin_incident_update">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="id" value="<?= $incident->getId() ?>">
                <div class="field">
                    <label for="incident-status"><?= i18n_text('Status') ?></label>
                    <select id="incident-status" name="status" required>
                        <?php foreach ($allowedNextStatuses as $status): ?>
                            <?php $statusKey = i18n_enum_key($status); ?>
                            <option value="<?= e($status) ?>" data-i18n-key="<?= e($statusKey) ?>" <?= $status === $incident->getStatus() ? 'selected' : '' ?>>
                                <?= e(i18n_translate($statusKey)) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="incident-priority"><?= i18n_text('Priority') ?></label>
                    <select id="incident-priority" name="priority" required>
                        <?php foreach (IncidentController::PRIORITIES as $priority): ?>
                            <?php $priorityKey = i18n_enum_key($priority); ?>
                            <option value="<?= e($priority) ?>" data-i18n-key="<?= e($priorityKey) ?>" <?= $priority === $priorityValue ? 'selected' : '' ?>>
                                <?= e(i18n_translate($priorityKey)) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary"><?= i18n_text('Save management update') ?></button>
            </form>
        </aside>
    <?php endif; ?>

    <section class="card incident-tasks ur-detail-tasks">
        <div class="incident-tasks-heading">
            <div>
                <h2><?= i18n_text('Tasks') ?></h2>
                <p class="sub"><?= i18n_text($isAdmin ? 'Tasks assigned to this incident.' : 'Tasks related to your incident.') ?></p>
            </div>
            <?php if ($isAdmin): ?>
                <a class="btn btn-primary" href="index.php?action=task_create&amp;incident_id=<?= $incident->getId() ?>">
                    <?= icon('plus', 17) ?> <?= i18n_text('Add Task') ?>
                </a>
            <?php endif; ?>
        </div>

        <?php if ($tasks): ?>
            <div class="incident-task-list">
                <?php foreach ($tasks as $task): ?>
                    <article class="incident-task">
                        <div class="incident-task-main">
                            <h3><?= e($task->getTitle()) ?></h3>
                            <div class="incident-meta">
                                <span><?= i18n_text('Assigned team:') ?> <?= $task->getAssignedTeam() !== null && $task->getAssignedTeam() !== '' ? e($task->getAssignedTeam()) : i18n_text('Not assigned') ?></span>
                                <span><?= i18n_text('Due:') ?> <?= $task->getDueDate() !== null ? e($task->getDueDate()) : i18n_text('No due date') ?></span>
                                <span><?= i18n_text('Status:') ?> <b><?= i18n_enum($task->getStatus()) ?></b></span>
                            </div>
                        </div>
                        <?php if ($isAdmin): ?>
                            <div class="incident-task-actions">
                                <a class="btn btn-light btn-sm"
                                   href="index.php?action=task_edit&amp;incident_id=<?= $incident->getId() ?>&amp;id=<?= $task->getId() ?>">
                                    <?= i18n_text('Edit') ?>
                                </a>
                                <form method="POST" action="index.php?action=task_delete"
                                      data-confirm="<?= e(i18n_translate('Delete this task?')) ?>"
                                      data-i18n-confirm="Delete this task?">
                                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                    <input type="hidden" name="incident_id" value="<?= $incident->getId() ?>">
                                    <input type="hidden" name="id" value="<?= $task->getId() ?>">
                                    <button class="btn btn-danger btn-sm" type="submit"><?= i18n_text('Delete') ?></button>
                                </form>
                            </div>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="muted incident-task-empty"><?= i18n_text('No tasks are assigned to this incident.') ?></p>
        <?php endif; ?>
    </section>
</div></section>
</div>
<?php
$content = ob_get_clean();
$title = $incident->getTitle();
$titleIsUserContent = true;
$activePage = $isAdmin ? 'incidents' : 'incidents';
$includeIncidentMap = $hasMapCoordinates;
if ($isAdmin) {
    $layoutBodyClass = 'admin-incident-detail admin-urban-reporting';
    require __DIR__ . '/layout_admin.php';
} else {
    require __DIR__ . '/layout.php';
}
