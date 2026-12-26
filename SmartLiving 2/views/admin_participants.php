<?php
// Back office - participants of one event + attendance
// Expects: $user (UserModel), $event (GreenEventModel), $participants (EventParticipationModel[]), $status (string),
//          $flash (?array), $csrfToken (string)
require_once __DIR__ . '/partials/helpers.php';
ob_start();
?>
<link rel="stylesheet" href="views/assets/css/green_events_admin.css">
<script src="views/assets/js/green_events.js" defer></script>
<?php

$labels  = ['registered' => ['Registered', 'status-active'], 'attended' => ['Attended', 'status-attended'], 'cancelled' => ['Cancelled', 'status-suspended']];
$started = $event->isPast();
?>
<section class="ph">
    <div>
        <p class="crumb"><a href="index.php?action=admin_events">Admin / Green events</a> / Participants</p>
        <h1><?= e($event->getTitle()) ?></h1>
        <p><?= e(date('l j F Y · H:i', strtotime($event->getEventDate()))) ?> · <?= e($event->getLocation()) ?></p>
    </div>
    <a href="index.php?action=admin_event_edit&amp;id=<?= $event->getId() ?>" class="btn btn-light"><?= icon('edit', 16) ?> Edit event</a>
</section>

<?php $alertErrors = []; require __DIR__ . '/partials/alerts.php'; ?>

<section class="kpis kpis-3">
    <article class="kpi"><div class="i" style="background:#E8EFFD;color:#2563EB"><?= icon('users', 26) ?></div><div><b><?= $event->getParticipantCount() ?></b><span>Participants</span></div></article>
    <article class="kpi"><div class="i" style="background:#E7F6EC;color:#16A34A"><?= icon('tag', 26) ?></div><div><b><?= $event->getBookedTickets() ?> / <?= $event->getCapacity() ?></b><span>Tickets booked</span></div></article>
    <article class="kpi"><div class="i" style="background:#FFF7E6;color:#B45309"><?= icon('star', 26) ?></div><div><b>+<?= $event->getPoints() ?></b><span>Points per attendee</span></div></article>
</section>

<section class="panel">
    <div class="hd">
        <div>
            <h3>Participants</h3>
            <p class="sub" style="margin:0"><?= $started ? 'Mark the people who came: they earn the green points.' : 'Attendance opens when the event starts.' ?></p>
        </div>
        <form class="filters" method="GET" action="index.php">
            <input type="hidden" name="action" value="admin_participants">
            <input type="hidden" name="id" value="<?= $event->getId() ?>">
            <label class="sr-only" for="p-status">Status</label>
            <select id="p-status" name="status">
                <option value="">All statuses</option>
                <?php foreach ($labels as $key => [$label]): ?>
                    <option value="<?= $key ?>" <?= $status === $key ? 'selected' : '' ?>><?= $label ?></option>
                <?php endforeach; ?>
            </select>
            <button class="btn btn-light" type="submit"><?= icon('filter', 16) ?> Apply</button>
        </form>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
            <tr><th>Participant</th><th>Tickets</th><th>Ticket code</th><th>Registered</th><th>Status</th><th>Actions</th></tr>
            </thead>
            <tbody>
            <?php foreach ($participants as $p): [$label, $cls] = $labels[$p->getStatus()] ?? [$p->getStatus(), '']; ?>
                <tr>
                    <td><b><?= e($p->getUserName()) ?></b><br><small class="muted"><?= e($p->getUserEmail()) ?></small></td>
                    <td><?= $p->getNumberOfTickets() ?></td>
                    <td><code><?= e($p->getTicketCode()) ?></code></td>
                    <td class="nowrap"><?= e(date('d M Y', strtotime($p->getRegisteredAt()))) ?></td>
                    <td><span class="status-badge <?= $cls ?>"><?= e($label) ?></span></td>
                    <td>
                        <div class="acts">
                            <?php if ($p->getStatus() === 'registered' && $started): ?>
                                <form method="POST" action="index.php?action=admin_attendance" class="inline">
                                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                    <input type="hidden" name="id" value="<?= $p->getId() ?>">
                                    <input type="hidden" name="attended" value="1">
                                    <button type="submit" class="text-btn ok"><?= icon('check', 14) ?> Present</button>
                                </form>
                            <?php elseif ($p->getStatus() === 'attended'): ?>
                                <form method="POST" action="index.php?action=admin_attendance" class="inline"
                                      data-confirm="Undo the attendance? <?= $event->getPoints() ?> points will be taken back.">
                                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                    <input type="hidden" name="id" value="<?= $p->getId() ?>">
                                    <input type="hidden" name="attended" value="0">
                                    <button type="submit" class="text-btn">Undo</button>
                                </form>
                            <?php endif; ?>
                            <?php if ($p->getStatus() === 'registered'): ?>
                                <form method="POST" action="index.php?action=admin_participation_cancel" class="inline"
                                      data-confirm="Cancel the registration of <?= e($p->getUserName()) ?>?">
                                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                    <input type="hidden" name="id" value="<?= $p->getId() ?>">
                                    <button type="submit" class="text-btn danger">Cancel</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($participants)): ?>
                <tr><td colspan="6" class="empty">No participants yet.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php
$content = ob_get_clean();
$title = 'Participants';
$activePage = 'events';
require __DIR__ . '/layout_admin.php';
