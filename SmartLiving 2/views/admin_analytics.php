<?php
require_once __DIR__ . '/partials/helpers.php';

$summary = $incidentAnalytics['summary'];
$decimalSeparator = I18n::locale() === 'fr' ? ',' : '.';
$resolutionRate = number_format($summary['resolutionRate'], 1, $decimalSeparator) . '%';
$monthNames = [
    1 => 'January',
    2 => 'February',
    3 => 'March',
    4 => 'April',
    5 => 'May',
    6 => 'June',
    7 => 'July',
    8 => 'August',
    9 => 'September',
    10 => 'October',
    11 => 'November',
    12 => 'December',
];
$charts = [
    [
        'title' => 'Incidents per month',
        'type' => 'month',
        'rows' => $incidentAnalytics['byMonth'],
        'empty' => $summary['total'] === 0,
    ],
    [
        'title' => 'Incidents by category',
        'type' => 'category',
        'rows' => $incidentAnalytics['byCategory'],
        'empty' => $incidentAnalytics['byCategory'] === [],
    ],
    [
        'title' => 'Incidents by status',
        'type' => 'status',
        'rows' => $incidentAnalytics['byStatus'],
        'empty' => $incidentAnalytics['byStatus'] === [],
    ],
    [
        'title' => 'Incidents by priority',
        'type' => 'priority',
        'rows' => $incidentAnalytics['byPriority'],
        'empty' => $incidentAnalytics['byPriority'] === [],
    ],
];

ob_start();
?>
<div class="urban-reporting-page urban-reporting-admin ur-analytics-dashboard">
<section class="analytics-page">
    <header class="ph ur-admin-heading">
        <div>
            <p class="crumb"><?= i18n_text('Admin / Urban Reporting') ?></p>
            <h1><?= i18n_text('Urban Reporting Analytics') ?></h1>
            <p><?= i18n_text('Review incident trends and response workload.') ?></p>
</div>
        <a href="index.php?action=admin_incidents" class="btn btn-light"><?= icon('alert', 17) ?> <?= i18n_text('Incident Management') ?></a>
    </header>

    <div class="kpis analytics-kpis">
        <article class="kpi ur-metric-card ur-metric-total">
            <div class="i t-teal"><?= icon('alert', 24) ?></div>
            <div><b><?= (int) $summary['total'] ?></b><span><?= i18n_text('Total incidents') ?></span></div>
        </article>
        <article class="kpi ur-metric-card ur-metric-pending">
            <div class="i t-orange"><?= icon('clock', 24) ?></div>
            <div><b><?= (int) $summary['pending'] ?></b><span><?= i18n_text('Pending incidents') ?></span></div>
        </article>
        <article class="kpi ur-metric-card ur-metric-progress">
            <div class="i t-blue"><?= icon('tool', 24) ?></div>
            <div><b><?= (int) $summary['inProgress'] ?></b><span><?= i18n_text('In-progress incidents') ?></span></div>
        </article>
        <article class="kpi ur-metric-card ur-metric-resolved">
            <div class="i t-green"><?= icon('check', 24) ?></div>
            <div><b><?= (int) $summary['resolved'] ?></b><span><?= i18n_text('Resolved incidents') ?></span></div>
        </article>
        <article class="kpi ur-metric-card ur-metric-rate">
            <div class="i t-purple"><?= icon('chart', 24) ?></div>
            <div>
                <b><?= e($resolutionRate) ?></b>
                <span><?= i18n_text('Resolution rate') ?></span>
                <small class="muted"><?= i18n_text('Calculated as resolved incidents divided by all incidents.') ?></small>
            </div>
        </article>
        <article class="kpi ur-metric-card ur-metric-users">
            <div class="i t-blue"><?= icon('users', 24) ?></div>
            <div><b><?= (int) $totalUsers ?></b><span><?= i18n_text('Total users') ?></span></div>
        </article>
        <article class="kpi ur-metric-card ur-metric-active">
            <div class="i t-amber"><?= icon('tool', 24) ?></div>
            <div><b><?= (int) $taskAnalytics['active'] ?></b><span><?= i18n_text('Active tasks') ?></span></div>
        </article>
        <article class="kpi ur-metric-card ur-metric-overdue">
            <div class="i t-red"><?= icon('clock', 24) ?></div>
            <div><b><?= (int) $taskAnalytics['overdue'] ?></b><span><?= i18n_text('Overdue tasks') ?></span></div>
        </article>
    </div>

    <div class="analytics-chart-grid">
        <?php foreach ($charts as $chart):
            $maxValue = 0;
            foreach ($chart['rows'] as $row) {
                $maxValue = max($maxValue, (int) $row['total']);
            }
        ?>
            <section class="panel analytics-chart ur-analytics-chart ur-chart-<?= e($chart['type']) ?>">
                <h2><?= i18n_text($chart['title']) ?></h2>
                <?php if ($chart['empty']): ?>
                    <p class="analytics-empty"><?= i18n_text('No incident data yet.') ?></p>
                <?php else: ?>
                    <ol class="analytics-chart-list">
                        <?php foreach ($chart['rows'] as $row):
                            $count = (int) $row['total'];
                            $width = $maxValue > 0 && $count > 0
                                ? max(3, (int) round($count * 100 / $maxValue))
                                : 0;
                            if ($chart['type'] === 'month') {
                                $label = i18n_text($monthNames[(int) $row['month']]) . ' ' . e($row['year']);
                            } elseif ($chart['type'] === 'category') {
                                $label = $row['categoryName'] === null
                                    ? i18n_text('Uncategorized')
                                    : e($row['categoryName']);
                            } elseif ($chart['type'] === 'priority' && $row['label'] === null) {
                                $label = i18n_text('Unassigned');
                            } else {
                                $label = i18n_enum((string) $row['label']);
                            }
                        ?>
                            <li class="analytics-chart-row">
                                <span class="analytics-chart-label"><?= $label ?></span>
                                <span class="analytics-chart-track" aria-hidden="true"><i style="width:<?= $width ?>%"></i></span>
                                <strong><?= $count ?></strong>
                            </li>
                        <?php endforeach; ?>
                    </ol>
                <?php endif; ?>
            </section>
        <?php endforeach; ?>
    </div>
</section>
 </div>
<?php
$content = ob_get_clean();
$title = 'Urban Reporting Analytics';
$activePage = 'analytics';
$layoutBodyClass = 'admin-analytics admin-urban-reporting';
require __DIR__ . '/layout_admin.php';
