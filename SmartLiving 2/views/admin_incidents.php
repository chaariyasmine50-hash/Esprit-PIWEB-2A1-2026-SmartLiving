<?php
require_once __DIR__ . '/partials/helpers.php';
ob_start();
?>
<div class="ph">
    <div>
        <p class="crumb">Admin / Urban Reporting</p>
        <h1>Incident Management</h1>
        <p>Review citizen reports, update their status and assign a priority.</p>
    </div>
    <a href="index.php?action=admin_incident_categories" class="btn btn-light"><?= icon('tag', 17) ?> Categories</a>
</div>

<?php $alertErrors = []; require __DIR__ . '/partials/alerts.php'; ?>

<div class="kpis incident-kpis">
    <?php foreach ([
        ['SUBMITTED', 'Submitted', 't-orange'],
        ['IN_PROGRESS', 'In progress', 't-blue'],
        ['RESOLVED', 'Resolved', 't-green'],
        ['REJECTED', 'Rejected', 't-red'],
    ] as [$key, $label, $class]): ?>
        <div class="kpi"><div class="i <?= e($class) ?>"><?= icon($key === 'RESOLVED' ? 'check' : ($key === 'REJECTED' ? 'ban' : 'clock'), 22) ?></div>
            <div><b><?= (int) $stats[$key] ?></b><span><?= e($label) ?></span></div>
        </div>
    <?php endforeach; ?>
</div>

<div class="panel incident-admin-panel">
    <div class="hd">
        <div><h3>All incidents</h3><p class="sub" style="margin:0"><?= count($incidents) ?> matching report(s)</p></div>
        <form class="filters incident-filters" method="GET" action="index.php">
            <input type="hidden" name="action" value="admin_incidents">
            <input name="q" value="<?= e($filters['q']) ?>" maxlength="100" placeholder="Search reports or citizens">
            <select name="status" aria-label="Filter by status">
                <option value="">All statuses</option>
                <?php foreach (IncidentController::STATUSES as $status): ?>
                    <option value="<?= e($status) ?>" <?= $filters['status'] === $status ? 'selected' : '' ?>>
                        <?= e(str_replace('_', ' ', $status)) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <select name="category_id" aria-label="Filter by category">
                <option value="">All categories</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= $category->getId() ?>" <?= $filters['category_id'] === (string) $category->getId() ? 'selected' : '' ?>>
                        <?= e($category->getName()) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-primary"><?= icon('filter', 16) ?> Filter</button>
            <a href="index.php?action=admin_incidents" class="btn btn-light">Clear</a>
        </form>
    </div>

    <div class="incident-table-wrap">
        <table>
            <thead>
                <tr><th>Report</th><th>Citizen</th><th>Category</th><th>Location</th><th>Status</th><th>Priority</th><th>Duplicate check</th><th>Created</th><th>Manage</th></tr>
            </thead>
            <tbody>
            <?php foreach ($incidents as $record):
                $incident = $record['incident'];
                $statusClass = match ($incident->getStatus()) {
                    'RESOLVED' => 't-green',
                    'REJECTED' => 't-red',
                    'IN_PROGRESS' => 't-blue',
                    default => 't-orange',
                };
                $nextStatuses = match ($incident->getStatus()) {
                    'SUBMITTED' => ['SUBMITTED', 'IN_PROGRESS', 'REJECTED'],
                    'IN_PROGRESS' => ['IN_PROGRESS', 'RESOLVED', 'REJECTED'],
                    'RESOLVED', 'REJECTED' => [$incident->getStatus()],
                    default => [$incident->getStatus()],
                };
                $priorityValue = in_array($incident->getPriority(), IncidentController::PRIORITIES, true)
                    ? $incident->getPriority()
                    : 'LOW';
            ?>
                <tr>
                    <td><a class="incident-report-link" href="index.php?action=incident_show&amp;id=<?= $incident->getId() ?>">
                        <b><?= e($incident->getTitle()) ?></b><small>#<?= $incident->getId() ?></small>
                    </a></td>
                    <td><?= e($record['citizenName']) ?><small class="table-sub"><?= e($record['username']) ?></small></td>
                    <td><?= e($record['categoryName'] ?? 'Uncategorized') ?></td>
                    <td><?= e($incident->getLocation() ?? '—') ?></td>
                    <td><span class="tag <?= e($statusClass) ?>"><?= e(str_replace('_', ' ', $incident->getStatus())) ?></span></td>
                    <td>
                        <div class="incident-priority-review">
                            <span>Final: <?= e($incident->getPriority() ?? 'Unassigned') ?></span>
                            <small><b>Suggested:</b> <?= e($record['suggestedPriority']) ?></small>
                            <small><?= e($record['priorityReason']) ?></small>
                        </div>
                    </td>
                    <td>
                        <?php if ($record['potentialDuplicate']): ?>
                            <span class="tag t-orange" title="Similar category, location and wording found within 30 days">Possible duplicate</span>
                        <?php else: ?>
                            <span class="muted">—</span>
                        <?php endif; ?>
                    </td>
                    <td><?= e($incident->getCreatedAt()) ?></td>
                    <td>
                        <div class="incident-manage">
                            <a class="icon-btn e" href="index.php?action=incident_show&amp;id=<?= $incident->getId() ?>" title="View details"><?= icon('eye', 16) ?></a>
                            <form method="POST" action="index.php?action=admin_incident_update">
                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                <input type="hidden" name="id" value="<?= $incident->getId() ?>">
                                <select name="status" aria-label="Status for incident <?= $incident->getId() ?>">
                                    <?php foreach ($nextStatuses as $status): ?>
                                        <option value="<?= e($status) ?>" <?= $status === $incident->getStatus() ? 'selected' : '' ?>>
                                            <?= e(str_replace('_', ' ', $status)) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <select name="priority" aria-label="Priority for incident <?= $incident->getId() ?>">
                                    <?php foreach (IncidentController::PRIORITIES as $priority): ?>
                                        <option value="<?= e($priority) ?>" <?= $priority === $priorityValue ? 'selected' : '' ?>>
                                            <?= e(ucfirst(strtolower($priority))) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <button class="btn btn-primary btn-sm" type="submit">Save</button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$incidents): ?>
                <tr><td class="empty" colspan="9">No incidents match the selected filters.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php
$content = ob_get_clean();
$title = 'Incident Management';
$activePage = 'incidents';
require __DIR__ . '/layout_admin.php';
