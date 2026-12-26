<?php
// Back office - Green events: list + filters + stats
// Expects: $user (UserModel), $events (GreenEventModel[]), $stats (array), $categories (array),
//          $q, $category, $when (string), $flash (?array), $csrfToken (string)
require_once __DIR__ . '/partials/helpers.php';
ob_start();
?>
<link rel="stylesheet" href="views/assets/css/green_events_admin.css">
<script src="views/assets/js/green_events.js" defer></script>
<?php
$hasFilters = $q !== '' || $category !== '' || $when !== 'all';
?>
<section class="ph">
    <div>
        <p class="crumb">Admin / Green events</p>
        <h1>Green events</h1>
        <p>Create events, follow registrations and take attendance.</p>
    </div>
    <a href="index.php?action=admin_event_create" class="btn btn-primary"><?= icon('plus', 18) ?> Add event</a>
</section>

<?php $alertErrors = []; require __DIR__ . '/partials/alerts.php'; ?>

<section class="kpis">
    <article class="kpi"><div class="i" style="background:#E7F6EC;color:#16A34A"><?= icon('calendar', 26) ?></div><div><b><?= $stats['upcoming'] ?></b><span>Upcoming events</span></div></article>
    <article class="kpi"><div class="i" style="background:#E8EFFD;color:#2563EB"><?= icon('users', 26) ?></div><div><b><?= $stats['registrations'] ?></b><span>Registrations</span></div></article>
    <article class="kpi"><div class="i" style="background:#E6F2EF;color:#0F766E"><?= icon('check', 26) ?></div><div><b><?= $stats['attended'] ?></b><span>Attendances</span></div></article>
    <article class="kpi"><div class="i" style="background:#FFF7E6;color:#B45309"><?= icon('star', 26) ?></div><div><b><?= $stats['points_given'] ?></b><span>Green points given</span></div></article>
</section>

<section class="panel">
    <div class="hd">
        <div><h3>All events</h3><p class="sub" style="margin:0"><?= count($events) ?> result(s)</p></div>
        <form class="filters" method="GET" action="index.php" role="search">
            <input type="hidden" name="action" value="admin_events">
            <label class="sr-only" for="ev-search">Search</label>
            <input id="ev-search" name="q" type="search" maxlength="100" placeholder="Title or place" value="<?= e($q) ?>">
            <label class="sr-only" for="ev-category">Category</label>
            <select id="ev-category" name="category">
                <option value="">All categories</option>
                <?php foreach ($categories as $key => $label): ?>
                    <option value="<?= e($key) ?>" <?= $category === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
            <label class="sr-only" for="ev-when">Period</label>
            <select id="ev-when" name="when">
                <option value="all" <?= $when === 'all' ? 'selected' : '' ?>>All dates</option>
                <option value="upcoming" <?= $when === 'upcoming' ? 'selected' : '' ?>>Upcoming</option>
                <option value="past" <?= $when === 'past' ? 'selected' : '' ?>>Past</option>
            </select>
            <button class="btn btn-light" type="submit"><?= icon('filter', 16) ?> Apply</button>
            <?php if ($hasFilters): ?><a class="btn btn-light" href="index.php?action=admin_events">Clear</a><?php endif; ?>
        </form>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
            <tr><th>Date</th><th>Event</th><th>Category</th><th>Seats</th><th>Points</th><th>Status</th><th>Actions</th></tr>
            </thead>
            <tbody>
            <?php foreach ($events as $ev): ?>
                <tr>
                    <td class="nowrap"><b><?= e(date('d M Y', strtotime($ev->getEventDate()))) ?></b><br><small class="muted"><?= e(date('H:i', strtotime($ev->getEventDate()))) ?></small></td>
                    <td><b><?= e($ev->getTitle()) ?></b><br><small class="muted"><?= e($ev->getLocation()) ?></small></td>
                    <td><span class="tag t-teal"><?= e($categories[$ev->getCategory()] ?? '') ?></span></td>
                    <td class="nowrap"><a href="index.php?action=admin_participants&amp;id=<?= $ev->getId() ?>"><?= $ev->getBookedTickets() ?> / <?= $ev->getCapacity() ?></a></td>
                    <td>+<?= $ev->getPoints() ?></td>
                    <td>
                        <?php if ($ev->getStatus() === 'cancelled'): ?>
                            <span class="status-badge status-suspended">Cancelled</span>
                        <?php elseif ($ev->isPast()): ?>
                            <span class="tag t-gray">Past</span>
                        <?php elseif ($ev->isFull()): ?>
                            <span class="tag t-orange">Full</span>
                        <?php else: ?>
                            <span class="status-badge status-active">Open</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div class="acts">
                            <a href="index.php?action=admin_participants&amp;id=<?= $ev->getId() ?>" class="icon-btn" title="Participants"><?= icon('users', 16) ?></a>
                            <a href="index.php?action=admin_event_edit&amp;id=<?= $ev->getId() ?>" class="icon-btn e" title="Edit"><?= icon('edit', 16) ?></a>
                            <form method="POST" action="index.php?action=admin_event_delete" class="inline"
                                  data-confirm="Delete the event <?= e($ev->getTitle()) ?> and its <?= $ev->getParticipantCount() ?> registrations?">
                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                <input type="hidden" name="id" value="<?= $ev->getId() ?>">
                                <button type="submit" class="icon-btn d" title="Delete"><?= icon('trash', 16) ?></button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($events)): ?>
                <tr><td colspan="7" class="empty"><?= $hasFilters ? 'No event matches your filters.' : 'No events yet. Create the first one.' ?></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php
$content = ob_get_clean();
$title = 'Green events';
$activePage = 'events';
require __DIR__ . '/layout_admin.php';
