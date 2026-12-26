<?php
// Front office - my registrations to green events
// Expects: $participations (EventParticipationModel[]), $flash (?array), $csrfToken (string)
require_once __DIR__ . '/partials/helpers.php';
ob_start();
?>
<link rel="stylesheet" href="views/assets/css/green_events.css">
<script src="views/assets/js/green_events.js" defer></script>
<?php

$labels = ['registered' => ['Registered', 't-teal'], 'attended' => ['Attended', 't-green'], 'cancelled' => ['Cancelled', 't-gray']];
?>
<section class="page-head"><div class="container">
    <p class="crumbs"><a href="index.php?action=events">Green events</a> / My tickets</p>
    <h1>My tickets</h1>
    <p>All the green events you registered for.</p>
</div></section>

<section class="block"><div class="container">
    <?php $alertErrors = []; require __DIR__ . '/partials/alerts.php'; ?>

    <div class="card">
        <table class="t tickets-table">
            <thead>
            <tr><th>Event</th><th>Date</th><th>Tickets</th><th>Code</th><th>Status</th><th></th></tr>
            </thead>
            <tbody>
            <?php foreach ($participations as $p): [$label, $cls] = $labels[$p->getStatus()] ?? [$p->getStatus(), 't-gray']; ?>
                <tr>
                    <td><a href="index.php?action=event&amp;id=<?= $p->getEventId() ?>"><b><?= e($p->getEventTitle()) ?></b></a><br><small class="muted"><?= e($p->getEventLocation()) ?></small></td>
                    <td><?= e(date('d M Y · H:i', strtotime($p->getEventDate()))) ?></td>
                    <td><?= $p->getNumberOfTickets() ?></td>
                    <td><code><?= e($p->getTicketCode()) ?></code></td>
                    <td><span class="tag <?= $cls ?>"><?= e($label) ?></span></td>
                    <td>
                        <?php if ($p->getStatus() === 'registered' && strtotime($p->getEventDate()) > time()): ?>
                            <a href="index.php?action=event&amp;id=<?= $p->getEventId() ?>" class="btn btn-outline btn-sm"><?= icon('edit', 14) ?> Edit</a>
                            <form method="POST" action="index.php?action=event_cancel" data-confirm="Cancel your registration?">
                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                <input type="hidden" name="id" value="<?= $p->getId() ?>">
                                <input type="hidden" name="back" value="my_tickets">
                                <button type="submit" class="btn btn-outline btn-sm">Cancel</button>
                            </form>
                        <?php elseif ($p->getStatus() === 'attended'): ?>
                            <span class="ev-pts">+<?= $p->getEventPoints() ?> pts</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($participations)): ?>
                <tr><td colspan="6" class="muted center">You have not joined any event yet. <a href="index.php?action=events">See the events</a></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div></section>
<?php
$content = ob_get_clean();
$title = 'My tickets - Smart Living';
$activePage = 'events';
require __DIR__ . '/layout.php';
