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
$allowedNextStatuses = match ($incident->getStatus()) {
    'SUBMITTED' => ['SUBMITTED', 'IN_PROGRESS', 'REJECTED'],
    'IN_PROGRESS' => ['IN_PROGRESS', 'RESOLVED', 'REJECTED'],
    'RESOLVED', 'REJECTED' => [$incident->getStatus()],
    default => [$incident->getStatus()],
};
?>
<section class="page-head"><div class="container">
    <p class="crumbs"><?= $isAdmin ? 'Admin / Incident Management' : 'Urban Reporting / My incidents' ?></p>
    <h1><?= e($incident->getTitle()) ?></h1>
    <p>Incident #<?= $incident->getId() ?> · <?= e($record['categoryName'] ?? 'Uncategorized') ?></p>
</div></section>

<section class="block"><div class="container incident-detail-layout">
    <?php $alertErrors = []; require __DIR__ . '/partials/alerts.php'; ?>
    <article class="card incident-detail">
        <div class="incident-title-row">
            <h2>Report details</h2>
            <span class="tag <?= e($statusClass) ?>"><?= e(str_replace('_', ' ', $incident->getStatus())) ?></span>
        </div>
        <p class="incident-description"><?= nl2br(e($incident->getDescription() ?? '')) ?></p>
        <dl class="incident-facts">
            <div><dt>Category</dt><dd><?= e($record['categoryName'] ?? 'Uncategorized') ?></dd></div>
            <div><dt>Location</dt><dd><?= e($incident->getLocation() ?? 'Not provided') ?></dd></div>
            <div><dt>Coordinates</dt><dd>
                <?= $incident->getLatitude() === null || $incident->getLongitude() === null
                    ? 'Not provided'
                    : e($incident->getLatitude() . ', ' . $incident->getLongitude()) ?>
            </dd></div>
            <div><dt>Submitted</dt><dd><?= e($incident->getCreatedAt()) ?></dd></div>
            <div><dt>Citizen</dt><dd><?= e($record['citizenName']) ?><?= $record['username'] !== '' ? ' (@' . e($record['username']) . ')' : '' ?></dd></div>
            <div><dt>Priority</dt><dd><?= e($incident->getPriority() ?? 'Not assigned') ?></dd></div>
        </dl>

        <?php if ($incident->getPhoto()): ?>
            <div class="incident-photo">
                <h3>Attached photo</h3>
                <a href="index.php?action=incident_photo&amp;id=<?= $incident->getId() ?>" target="_blank" rel="noopener">
                    <img src="index.php?action=incident_photo&amp;id=<?= $incident->getId() ?>" alt="Photo attached to this incident">
                </a>
            </div>
        <?php endif; ?>

        <div class="form-actions">
            <a href="<?= $isAdmin ? 'index.php?action=admin_incidents' : 'index.php?action=incidents' ?>" class="btn btn-light">Back to list</a>
            <?php if ($canEdit): ?>
                <a href="index.php?action=incident_edit&amp;id=<?= $incident->getId() ?>" class="btn btn-outline">Edit report</a>
                <form method="POST" action="index.php?action=incident_delete" data-confirm="Delete this submitted incident?">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <input type="hidden" name="id" value="<?= $incident->getId() ?>">
                    <button class="btn btn-danger" type="submit">Delete report</button>
                </form>
            <?php endif; ?>
        </div>
    </article>

    <?php if ($isAdmin): ?>
        <aside class="card">
            <h3>Manage incident</h3>
            <p class="sub">Status transitions are validated by the server.</p>
            <form method="POST" action="index.php?action=admin_incident_update">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="id" value="<?= $incident->getId() ?>">
                <div class="field">
                    <label for="incident-status">Status</label>
                    <select id="incident-status" name="status" required>
                        <?php foreach ($allowedNextStatuses as $status): ?>
                            <option value="<?= e($status) ?>" <?= $status === $incident->getStatus() ? 'selected' : '' ?>>
                                <?= e(str_replace('_', ' ', $status)) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="incident-priority">Priority</label>
                    <select id="incident-priority" name="priority" required>
                        <?php foreach (IncidentController::PRIORITIES as $priority): ?>
                            <option value="<?= e($priority) ?>" <?= $priority === $priorityValue ? 'selected' : '' ?>>
                                <?= e(ucfirst(strtolower($priority))) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary">Save management update</button>
            </form>
        </aside>
    <?php endif; ?>
</div></section>
<?php
$content = ob_get_clean();
$title = $incident->getTitle();
$activePage = $isAdmin ? 'incidents' : 'incidents';
if ($isAdmin) {
    require __DIR__ . '/layout_admin.php';
} else {
    require __DIR__ . '/layout.php';
}
