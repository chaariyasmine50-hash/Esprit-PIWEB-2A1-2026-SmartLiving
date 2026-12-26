<?php
// Front office - one event: details + registration (number of tickets) or my ticket
// Expects: $event (GreenEventModel), $myParticipation (?EventParticipationModel), $categories (array),
//          $maxTickets (int), $errors (array), $flash (?array), $csrfToken (string)
require_once __DIR__ . '/partials/helpers.php';
ob_start();
?>
<link rel="stylesheet" href="views/assets/css/green_events.css">
<script src="views/assets/js/green_events.js" defer></script>
<?php

$active    = $myParticipation && $myParticipation->getStatus() !== 'cancelled';
$canJoin   = !$active && $event->getStatus() === 'active' && !$event->isPast() && !$event->isFull();
$maxChoice = min($maxTickets, $event->getSeatsLeft());
$pct       = $event->getCapacity() > 0 ? (int) round($event->getBookedTickets() * 100 / $event->getCapacity()) : 100;
?>
<section class="page-head"><div class="container">
    <p class="crumbs"><a href="index.php?action=events">Green events</a> / <?= e($categories[$event->getCategory()] ?? '') ?></p>
    <h1><?= e($event->getTitle()) ?></h1>
    <p><?= icon('pin', 16) ?> <?= e($event->getLocation()) ?> &nbsp;·&nbsp; <?= icon('clock', 16) ?> <?= e(date('l j F Y · H:i', strtotime($event->getEventDate()))) ?></p>
</div></section>

<section class="block"><div class="container">
    <?php $alertErrors = $errors ?? []; require __DIR__ . '/partials/alerts.php'; ?>

    <div class="layout-side">
        <div class="card">
            <h3>About this event</h3>
            <p class="ev-desc"><?= nl2br(e($event->getDescription())) ?></p>

            <div class="ev-facts">
                <div><span>Category</span><b><?= e($categories[$event->getCategory()] ?? '') ?></b></div>
                <div><span>Green points</span><b>+<?= $event->getPoints() ?> pts</b></div>
                <div><span>Participants</span><b><?= $event->getParticipantCount() ?></b></div>
                <div><span>Seats left</span><b><?= $event->getSeatsLeft() ?> / <?= $event->getCapacity() ?></b></div>
            </div>
            <div class="seats big"><i style="width:<?= $pct ?>%"></i></div>
            <p class="muted small">You earn the green points when the organiser marks you as present on the day of the event.</p>
        </div>

        <aside class="side-col">
            <?php if ($active): ?>
                <!-- ===== My ticket ===== -->
                <div class="ticket">
                    <span class="ticket-label">Your ticket</span>
                    <b class="ticket-code"><?= e($myParticipation->getTicketCode()) ?></b>
                    <p><?= $myParticipation->getNumberOfTickets() ?> ticket(s) · <?= e(ucfirst($myParticipation->getStatus())) ?></p>
                    <?php if ($myParticipation->getStatus() === 'registered' && !$event->isPast() && $event->getStatus() === 'active'):
                        $maxEdit = min($maxTickets, $event->getSeatsLeft() + $myParticipation->getNumberOfTickets()); ?>
                        <form method="POST" action="index.php?action=event_participation_update" class="ticket-edit" novalidate data-validate>
                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                            <input type="hidden" name="id" value="<?= $myParticipation->getId() ?>">
                            <div class="field">
                                <label for="edit_tickets">Change the number of tickets</label>
                                <input type="number" id="edit_tickets" name="number_of_tickets" min="1" max="<?= $maxEdit ?>"
                                       value="<?= $myParticipation->getNumberOfTickets() ?>" data-ev-rules="required|range:1:<?= $maxEdit ?>">
                                <small class="err"></small>
                            </div>
                            <button type="submit" class="btn btn-primary btn-block"><?= icon('edit', 16) ?> Update my registration</button>
                        </form>
                    <?php endif; ?>
                    <?php if ($myParticipation->getStatus() === 'registered' && !$event->isPast()): ?>
                        <form method="POST" action="index.php?action=event_cancel" data-confirm="Cancel your registration for this event?">
                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                            <input type="hidden" name="id" value="<?= $myParticipation->getId() ?>">
                            <button type="submit" class="btn btn-outline btn-block">Cancel my registration</button>
                        </form>
                    <?php elseif ($myParticipation->getStatus() === 'attended'): ?>
                        <p class="ticket-ok"><?= icon('check', 16) ?> You attended: +<?= $event->getPoints() ?> green points!</p>
                    <?php endif; ?>
                </div>
            <?php elseif ($canJoin): ?>
                <!-- ===== Registration form ===== -->
                <div class="card">
                    <h3>Join this event</h3>
                    <p class="sub">Bring your family or friends: up to <?= $maxTickets ?> tickets.</p>
                    <form method="POST" action="index.php?action=event_register&amp;id=<?= $event->getId() ?>" novalidate data-validate>
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                        <div class="field">
                            <label for="number_of_tickets">Number of tickets</label>
                            <input type="number" id="number_of_tickets" name="number_of_tickets" min="1" max="<?= $maxChoice ?>" value="1"
                                   data-ev-rules="required|range:1:<?= $maxChoice ?>">
                            <small class="err"></small>
                        </div>
                        <button type="submit" class="btn btn-primary btn-block"><?= icon('calendar', 18) ?> Register</button>
                    </form>
                </div>
            <?php else: ?>
                <div class="card ev-closed">
                    <?= icon('ban', 28) ?>
                    <h3><?= $event->getStatus() === 'cancelled' ? 'Event cancelled' : ($event->isPast() ? 'This event is over' : 'This event is full') ?></h3>
                    <p class="muted">Have a look at the other green events.</p>
                    <a href="index.php?action=events" class="btn btn-outline btn-block">All events</a>
                </div>
            <?php endif; ?>
        </aside>
    </div>
</div></section>
<?php
$content = ob_get_clean();
$title = $event->getTitle() . ' - Green events';
$activePage = 'events';
require __DIR__ . '/layout.php';
