<?php
require_once __DIR__ . '/partials/helpers.php';
ob_start();
?>
<div class="urban-reporting-page urban-reporting-admin ur-admin-dashboard">
<header class="ph ur-admin-heading">
    <div>
        <p class="crumb"><?= i18n_text('Admin / Urban Reporting') ?></p>
        <h1><?= i18n_text('Incident Management') ?></h1>
        <p><?= i18n_text('Review citizen reports, update their status and assign a priority.') ?></p>
    </div>
    <a href="index.php?action=admin_incident_categories" class="btn btn-light"><?= icon('tag', 17) ?> <?= i18n_text('Categories') ?></a>
</header>

<?php $alertErrors = []; require __DIR__ . '/partials/alerts.php'; ?>

<div class="kpis incident-kpis">
    <?php foreach ([
        ['SUBMITTED', 'Submitted', 't-orange'],
        ['IN_PROGRESS', 'In progress', 't-blue'],
        ['RESOLVED', 'Resolved', 't-green'],
        ['REJECTED', 'Rejected', 't-red'],
    ] as [$key, $label, $class]): ?>
        <div class="kpi ur-management-kpi"><div class="i <?= e($class) ?>"><?= icon($key === 'RESOLVED' ? 'check' : ($key === 'REJECTED' ? 'ban' : 'clock'), 22) ?></div>
            <div><b><?= (int) $stats[$key] ?></b><span><?= i18n_text($label) ?></span></div>
        </div>
    <?php endforeach; ?>
</div>

<div class="panel incident-admin-panel ur-management-panel">
    <div class="hd">
        <div><h3><?= i18n_text('All incidents') ?></h3><p class="sub" style="margin:0"><?= i18n_text(':count matching report(s)', ['count' => count($incidents)]) ?></p></div>
        <form class="filters incident-filters" method="GET" action="index.php">
            <input type="hidden" name="action" value="admin_incidents">
            <input name="q" value="<?= e($filters['q']) ?>" maxlength="100" placeholder="<?= e(i18n_translate('Search reports or citizens')) ?>"
                   data-i18n-placeholder="Search reports or citizens">
            <select name="status" aria-label="<?= e(i18n_translate('Filter by status')) ?>" data-i18n-aria-label="Filter by status">
                <option value="" data-i18n-key="All statuses"><?= e(i18n_translate('All statuses')) ?></option>
                <?php foreach (IncidentController::STATUSES as $status): ?>
                    <?php $statusKey = i18n_enum_key($status); ?>
                    <option value="<?= e($status) ?>" data-i18n-key="<?= e($statusKey) ?>" <?= $filters['status'] === $status ? 'selected' : '' ?>>
                        <?= e(i18n_translate($statusKey)) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <select name="category_id" aria-label="<?= e(i18n_translate('Filter by category')) ?>" data-i18n-aria-label="Filter by category">
                <option value="" data-i18n-key="All categories"><?= e(i18n_translate('All categories')) ?></option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= $category->getId() ?>" <?= $filters['category_id'] === (string) $category->getId() ? 'selected' : '' ?>>
                        <?= e($category->getName()) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-primary"><?= icon('filter', 16) ?> <?= i18n_text('Filter') ?></button>
            <a href="index.php?action=admin_incidents" class="btn btn-light"><?= i18n_text('Clear') ?></a>
        </form>
    </div>

    <div class="incident-table-wrap">
        <table>
            <thead>
                <tr><th><?= i18n_text('Report') ?></th><th><?= i18n_text('Citizen') ?></th><th><?= i18n_text('Category') ?></th><th><?= i18n_text('Location') ?></th><th><?= i18n_text('Status') ?></th><th><?= i18n_text('Priority') ?></th><th><?= i18n_text('Duplicate check') ?></th><th><?= i18n_text('Created') ?></th><th><?= i18n_text('Manage') ?></th></tr>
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
                $priorityClass = match ($incident->getPriority()) {
                    'HIGH' => 'ur-priority-high',
                    'MEDIUM' => 'ur-priority-medium',
                    'LOW' => 'ur-priority-low',
                    default => 'ur-priority-unassigned',
                };
                $suggestedPriorityClass = match ($record['suggestedPriority']) {
                    'HIGH' => 'ur-priority-high',
                    'MEDIUM' => 'ur-priority-medium',
                    default => 'ur-priority-low',
                };
            ?>
                <tr>
                    <td>
                        <span class="ur-table-mobile-label" data-i18n-key="Report"><?= i18n_text('Report') ?></span>
                        <div class="ur-cell-value">
                            <a class="incident-report-link" href="index.php?action=incident_show&amp;id=<?= $incident->getId() ?>">
                                <b><?= e($incident->getTitle()) ?></b><small>#<?= $incident->getId() ?></small>
                            </a>
                        </div>
                    </td>
                    <td>
                        <span class="ur-table-mobile-label" data-i18n-key="Citizen"><?= i18n_text('Citizen') ?></span>
                        <div class="ur-cell-value"><?= e($record['citizenName']) ?><small class="table-sub"><?= e($record['username']) ?></small></div>
                    </td>
                    <td>
                        <span class="ur-table-mobile-label" data-i18n-key="Category"><?= i18n_text('Category') ?></span>
                        <div class="ur-cell-value"><?= e($record['categoryName'] ?? 'Uncategorized') ?></div>
                    </td>
                    <td>
                        <span class="ur-table-mobile-label" data-i18n-key="Location"><?= i18n_text('Location') ?></span>
                        <div class="ur-cell-value"><?= e($incident->getLocation() ?? '—') ?></div>
                    </td>
                    <td>
                        <span class="ur-table-mobile-label" data-i18n-key="Status"><?= i18n_text('Status') ?></span>
                        <div class="ur-cell-value"><span class="tag <?= e($statusClass) ?>"><?= i18n_enum($incident->getStatus()) ?></span></div>
                    </td>
                    <td>
                        <span class="ur-table-mobile-label" data-i18n-key="Priority"><?= i18n_text('Priority') ?></span>
                        <div class="ur-cell-value">
                            <div class="incident-priority-review">
                                <span class="ur-priority-badge <?= e($priorityClass) ?>"><?= i18n_text('Final:') ?> <?= $incident->getPriority() !== null ? i18n_enum($incident->getPriority()) : i18n_text('Unassigned') ?></span>
                                <small><b><?= i18n_text('Suggested:') ?></b> <span class="ur-priority-suggestion <?= e($suggestedPriorityClass) ?>"><?= i18n_enum($record['suggestedPriority']) ?></span></small>
                                <?php
                                $priorityReason = $record['priorityReason'];
                                $riskPrefix = 'Potential safety or urgency wording detected: ';
                                if (str_starts_with($priorityReason, $riskPrefix)) {
                                    $riskPhrase = rtrim(substr($priorityReason, strlen($riskPrefix)), '.');
                                    echo '<small>' . i18n_text('Potential safety or urgency wording detected: :phrase.', ['phrase' => $riskPhrase]) . '</small>';
                                } else {
                                    echo '<small>' . i18n_text($priorityReason) . '</small>';
                                }
                                ?>
                            </div>
                        </div>
                    </td>
                    <td>
                        <span class="ur-table-mobile-label" data-i18n-key="Duplicate check"><?= i18n_text('Duplicate check') ?></span>
                        <div class="ur-cell-value">
                            <?php if ($record['potentialDuplicate']): ?>
                                <span class="tag t-orange" title="<?= e(i18n_translate('Similar category, location and wording found within 30 days')) ?>"
                                      data-i18n-title="Similar category, location and wording found within 30 days"><?= i18n_text('Possible duplicate') ?></span>
                            <?php else: ?>
                                <span class="muted">—</span>
                            <?php endif; ?>
                        </div>
                    </td>
                    <td>
                        <span class="ur-table-mobile-label" data-i18n-key="Created"><?= i18n_text('Created') ?></span>
                        <div class="ur-cell-value"><?= e($incident->getCreatedAt()) ?></div>
                    </td>
                    <td>
                        <span class="ur-table-mobile-label" data-i18n-key="Manage"><?= i18n_text('Manage') ?></span>
                        <div class="ur-cell-value">
                          <div class="incident-manage">
                            <a class="icon-btn e" href="index.php?action=incident_show&amp;id=<?= $incident->getId() ?>"
                               title="<?= e(i18n_translate('View details')) ?>" data-i18n-title="View details"
                               aria-label="<?= e(i18n_translate('View details')) ?>" data-i18n-aria-label="View details"><?= icon('eye', 16) ?></a>
                            <form method="POST" action="index.php?action=admin_incident_update">
                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                <input type="hidden" name="id" value="<?= $incident->getId() ?>">
                                <select name="status" aria-label="<?= e(i18n_translate('Status for incident :id', ['id' => $incident->getId()])) ?>"
                                        data-i18n-aria-label="Status for incident :id" data-i18n-values="<?= e(json_encode(['id' => $incident->getId()])) ?>">
                                    <?php foreach ($nextStatuses as $status): ?>
                                        <?php $statusKey = i18n_enum_key($status); ?>
                                        <option value="<?= e($status) ?>" data-i18n-key="<?= e($statusKey) ?>" <?= $status === $incident->getStatus() ? 'selected' : '' ?>>
                                            <?= e(i18n_translate($statusKey)) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <select name="priority" aria-label="<?= e(i18n_translate('Priority for incident :id', ['id' => $incident->getId()])) ?>"
                                        data-i18n-aria-label="Priority for incident :id" data-i18n-values="<?= e(json_encode(['id' => $incident->getId()])) ?>">
                                    <?php foreach (IncidentController::PRIORITIES as $priority): ?>
                                        <?php $priorityKey = i18n_enum_key($priority); ?>
                                        <option value="<?= e($priority) ?>" data-i18n-key="<?= e($priorityKey) ?>" <?= $priority === $priorityValue ? 'selected' : '' ?>>
                                            <?= e(i18n_translate($priorityKey)) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <button class="btn btn-primary btn-sm" type="submit"><?= i18n_text('Save') ?></button>
                            </form>
                          </div>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$incidents): ?>
                <tr class="ur-empty-row"><td class="empty" colspan="9"><?= i18n_text('No incidents match the selected filters.') ?></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
 </div>
<?php
$content = ob_get_clean();
$title = 'Incident Management';
$activePage = 'incidents';
$layoutBodyClass = 'admin-urban-reporting';
require __DIR__ . '/layout_admin.php';
