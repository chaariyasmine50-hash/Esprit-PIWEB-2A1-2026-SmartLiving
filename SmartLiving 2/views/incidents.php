<?php
require_once __DIR__ . '/partials/helpers.php';
ob_start();
?>
<section class="page-head"><div class="container">
    <p class="crumbs">Home / Urban Reporting</p>
    <h1>My incidents</h1>
    <p>Report an issue in your city and follow its progress.</p>
</div></section>

<section class="block"><div class="container">
    <?php $alertErrors = []; require __DIR__ . '/partials/alerts.php'; ?>
    <div class="sec-head left incident-heading">
        <div><span class="eyebrow">Urban reporting</span><h2>Your reports</h2></div>
        <a href="index.php?action=incident_create" class="btn btn-primary"><?= icon('plus', 18) ?> Report an issue</a>
    </div>

    <?php if (!$incidents): ?>
        <div class="card incident-empty">
            <h3>No incidents yet</h3>
            <p class="sub">Create your first report to let the municipality know about a local issue.</p>
            <a href="index.php?action=incident_create" class="btn btn-primary">Create an incident</a>
        </div>
    <?php else: ?>
        <div class="incident-list">
            <?php foreach ($incidents as $record):
                $incident = $record['incident'];
                $statusClass = match ($incident->getStatus()) {
                    'RESOLVED' => 't-green',
                    'REJECTED' => 't-red',
                    'IN_PROGRESS' => 't-blue',
                    default => 't-orange',
                };
            ?>
                <article class="card incident-card">
                    <div class="incident-thumb"><?= icon('alert', 24) ?></div>
                    <div class="incident-summary">
                        <div class="incident-title-row">
                            <h3><?= e($incident->getTitle()) ?></h3>
                            <span class="tag <?= e($statusClass) ?>"><?= e(str_replace('_', ' ', $incident->getStatus())) ?></span>
                        </div>
                        <p><?= e(mb_strimwidth($incident->getDescription() ?? '', 0, 180, '…', 'UTF-8')) ?></p>
                        <div class="incident-meta">
                            <span><?= icon('tag', 15) ?> <?= e($record['categoryName'] ?? 'Uncategorized') ?></span>
                            <span><?= icon('pin', 15) ?> <?= e($incident->getLocation() ?? 'No location') ?></span>
                            <span><?= icon('clock', 15) ?> <?= e($incident->getCreatedAt()) ?></span>
                        </div>
                    </div>
                    <div class="incident-actions">
                        <a class="btn btn-outline btn-sm" href="index.php?action=incident_show&amp;id=<?= $incident->getId() ?>">Details</a>
                        <?php if ($incident->getStatus() === 'SUBMITTED'): ?>
                            <a class="btn btn-light btn-sm" href="index.php?action=incident_edit&amp;id=<?= $incident->getId() ?>">Edit</a>
                            <form method="POST" action="index.php?action=incident_delete"
                                  data-confirm="Delete this submitted incident?">
                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                <input type="hidden" name="id" value="<?= $incident->getId() ?>">
                                <button class="btn btn-danger btn-sm" type="submit">Delete</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div></section>
<?php
$content = ob_get_clean();
$title = 'My incidents';
$activePage = 'incidents';
require __DIR__ . '/layout.php';
