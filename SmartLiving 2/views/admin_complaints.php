<?php
// Back office - all complaints: stats, search, filters
// Expects: $user (UserModel), $complaints (ComplaintModel[]), $stats (array), $categories, $statuses, $priorities (array),
//          $q, $status, $category, $priority (string), $flash (?array), $csrfToken (string)
require_once __DIR__ . '/partials/helpers.php';
require_once __DIR__ . '/partials/complaint_ui.php';
ob_start();
?>
<link rel="stylesheet" href="views/assets/css/complaints.css">
<link rel="stylesheet" href="views/assets/css/complaints_admin.css">
<script src="views/assets/js/complaints.js" defer></script>
<?php
$hasFilters = $q !== '' || $status !== '' || $category !== '' || $priority !== '';
?>
<section class="ph">
    <div>
        <p class="crumb">Admin / Complaints</p>
        <h1>Complaints</h1>
        <p>Answer the citizens, follow each complaint until it is resolved and see their satisfaction.</p>
    </div>
</section>

<?php $alertErrors = []; require __DIR__ . '/partials/alerts.php'; ?>

<section class="kpis">
    <article class="kpi"><div class="i" style="background:#FDECEC;color:#DC2626"><?= icon('flag', 26) ?></div><div><b><?= $stats['open'] ?></b><span>Waiting for an answer</span></div></article>
    <article class="kpi"><div class="i" style="background:#E8EFFD;color:#2563EB"><?= icon('clock', 26) ?></div><div><b><?= $stats['in_progress'] ?></b><span>In progress</span></div></article>
    <article class="kpi"><div class="i" style="background:#E7F6EC;color:#16A34A"><?= icon('check', 26) ?></div><div><b><?= $stats['resolved'] + $stats['closed'] ?></b><span>Resolved / closed</span></div></article>
    <article class="kpi"><div class="i" style="background:#FFF7E6;color:#B45309"><?= icon('star', 26) ?></div><div><b><?= $stats['avg_rating'] !== null ? $stats['avg_rating'] . ' / 5' : '–' ?></b><span>Satisfaction (<?= $stats['rating_count'] ?> ratings)</span></div></article>
</section>

<section class="panel">
    <div class="hd">
        <div><h3>All complaints</h3><p class="sub" style="margin:0"><?= count($complaints) ?> result(s)</p></div>
        <form class="filters" method="GET" action="index.php" role="search">
            <input type="hidden" name="action" value="admin_complaints">
            <label class="sr-only" for="c-search">Search</label>
            <input id="c-search" name="q" type="search" maxlength="100" placeholder="Reference, subject, citizen…" value="<?= e($q) ?>">
            <label class="sr-only" for="c-status">Status</label>
            <select id="c-status" name="status">
                <option value="">All statuses</option>
                <?php foreach ($statuses as $key => $label): ?>
                    <option value="<?= e($key) ?>" <?= $status === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
            <label class="sr-only" for="c-category">Category</label>
            <select id="c-category" name="category">
                <option value="">All categories</option>
                <?php foreach ($categories as $key => $label): ?>
                    <option value="<?= e($key) ?>" <?= $category === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
            <label class="sr-only" for="c-priority">Priority</label>
            <select id="c-priority" name="priority">
                <option value="">All priorities</option>
                <?php foreach ($priorities as $key => $label): ?>
                    <option value="<?= e($key) ?>" <?= $priority === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
            <button class="btn btn-light" type="submit"><?= icon('filter', 16) ?> Apply</button>
            <?php if ($hasFilters): ?><a class="btn btn-light" href="index.php?action=admin_complaints">Clear</a><?php endif; ?>
        </form>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
            <tr><th>Reference</th><th>Complaint</th><th>Citizen</th><th>Priority</th><th>Status</th><th>Messages</th><th>Actions</th></tr>
            </thead>
            <tbody>
            <?php foreach ($complaints as $c): ?>
                <tr>
                    <td class="nowrap"><code><?= e($c->getReference()) ?></code><br><small class="muted"><?= e(date('d M Y', strtotime($c->getCreatedAt()))) ?></small></td>
                    <td><a href="index.php?action=admin_complaint&amp;id=<?= $c->getId() ?>"><b><?= e($c->getSubject()) ?></b></a><br><small class="muted"><?= e($categories[$c->getCategory()] ?? '') ?><?= $c->getLocation() ? ' · ' . e($c->getLocation()) : '' ?></small></td>
                    <td><?= e($c->getUserName()) ?><br><small class="muted"><?= e($c->getUserEmail()) ?></small></td>
                    <td><?= complaint_priority_badge($c->getPriority()) ?></td>
                    <td><?= complaint_status_badge($c->getStatus()) ?><?php if ($c->getSatisfactionRating() !== null): ?><br><?= complaint_stars($c->getSatisfactionRating()) ?><?php endif; ?></td>
                    <td class="center"><?= $c->getResponseCount() ?></td>
                    <td>
                        <div class="acts">
                            <a href="index.php?action=admin_complaint&amp;id=<?= $c->getId() ?>" class="icon-btn" title="Open and answer"><?= icon('chat', 16) ?></a>
                            <form method="POST" action="index.php?action=admin_complaint_delete" class="inline"
                                  data-confirm="Delete the complaint <?= e($c->getReference()) ?> and its <?= $c->getResponseCount() ?> message(s)?">
                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                <input type="hidden" name="id" value="<?= $c->getId() ?>">
                                <button type="submit" class="icon-btn d" title="Delete"><?= icon('trash', 16) ?></button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($complaints)): ?>
                <tr><td colspan="7" class="empty"><?= $hasFilters ? 'No complaint matches your filters.' : 'No complaints yet.' ?></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php
$content = ob_get_clean();
$title = 'Complaints';
$activePage = 'complaints';
require __DIR__ . '/layout_admin.php';
