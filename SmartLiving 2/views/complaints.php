<?php
// Front office - my complaints
// Expects: $complaints (ComplaintModel[]), $stats (array), $status (string), $statuses, $categories (array),
//          $canCreate (bool), $flash (?array)
require_once __DIR__ . '/partials/helpers.php';
require_once __DIR__ . '/partials/complaint_ui.php';
ob_start();
?>
<link rel="stylesheet" href="views/assets/css/complaints.css">
<script src="views/assets/js/complaints.js" defer></script>

<section class="page-head"><div class="container">
    <p class="crumbs">Home / Complaints</p>
    <h1>My complaints</h1>
    <p>Not satisfied with a municipal service? File a complaint and follow the answer of the municipality here.</p>
</div></section>

<section class="block"><div class="container">
    <?php $alertErrors = []; require __DIR__ . '/partials/alerts.php'; ?>

    <div class="cp-summary">
        <a href="index.php?action=complaints&amp;status=open" class="<?= $status === 'open' ? 'on' : '' ?>"><b><?= $stats['open'] ?></b><span>Open</span></a>
        <a href="index.php?action=complaints&amp;status=in_progress" class="<?= $status === 'in_progress' ? 'on' : '' ?>"><b><?= $stats['in_progress'] ?></b><span>In progress</span></a>
        <a href="index.php?action=complaints&amp;status=resolved" class="<?= $status === 'resolved' ? 'on' : '' ?>"><b><?= $stats['resolved'] ?></b><span>Resolved</span></a>
        <a href="index.php?action=complaints&amp;status=closed" class="<?= $status === 'closed' ? 'on' : '' ?>"><b><?= $stats['closed'] ?></b><span>Closed</span></a>
    </div>

    <div class="cp-toolbar">
        <p class="muted"><?= $status !== '' && isset($statuses[$status]) ? e($statuses[$status]) . ' complaints · <a href="index.php?action=complaints">show all</a>' : count($complaints) . ' complaint(s)' ?></p>
        <?php if ($canCreate): ?>
            <a href="index.php?action=complaint_create" class="btn btn-primary"><?= icon('plus', 18) ?> New complaint</a>
        <?php else: ?>
            <span class="tag t-orange" title="Wait until one of them is closed">You have <?= ComplaintController::MAX_ACTIVE ?> complaints in progress</span>
        <?php endif; ?>
    </div>

    <?php if (empty($complaints)): ?>
        <div class="card cp-empty">
            <?= icon('flag', 34) ?>
            <h3><?= $status !== '' ? 'No complaint with this status' : 'You have not filed any complaint' ?></h3>
            <p class="muted">A broken street light, waste not collected, a dangerous road? Tell the municipality.</p>
            <?php if ($canCreate): ?><a href="index.php?action=complaint_create" class="btn btn-primary"><?= icon('plus', 18) ?> File a complaint</a><?php endif; ?>
        </div>
    <?php else: ?>
        <div class="cp-list">
            <?php foreach ($complaints as $c): ?>
                <a class="cp-item" href="index.php?action=complaint&amp;id=<?= $c->getId() ?>">
                    <div class="cp-ic"><?= icon('flag', 20) ?></div>
                    <div class="cp-main">
                        <div class="cp-line">
                            <code><?= e($c->getReference()) ?></code>
                            <span class="cp-cat"><?= e($categories[$c->getCategory()] ?? '') ?></span>
                        </div>
                        <h3><?= e($c->getSubject()) ?></h3>
                        <p class="muted small">
                            Filed on <?= e(date('d M Y', strtotime($c->getCreatedAt()))) ?>
                            · <?= $c->getResponseCount() ?> message(s)
                            · last activity <?= e(date('d M Y', strtotime($c->getLastActivity()))) ?>
                        </p>
                    </div>
                    <div class="cp-side">
                        <?= complaint_status_badge($c->getStatus()) ?>
                        <?php if ($c->getSatisfactionRating() !== null): ?><?= complaint_stars($c->getSatisfactionRating()) ?><?php endif; ?>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div></section>
<?php
$content = ob_get_clean();
$title = 'My complaints - Smart Living';
$activePage = 'complaints';
require __DIR__ . '/layout.php';
