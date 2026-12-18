<?php
// Front office - Green events: list of upcoming events
// Expects: $events (GreenEventModel[]), $categories (array), $q, $category (string), $myEventIds (int[]), $flash (?array)
require_once __DIR__ . '/partials/helpers.php';
ob_start();
?>
<link rel="stylesheet" href="views/assets/css/green_events.css">
<script src="views/assets/js/green_events.js" defer></script>
<?php

$catColors = ['cleanup' => '#2563EB', 'tree_planting' => '#16A34A', 'recycling' => '#0F766E', 'awareness' => '#B45309', 'cycling' => '#7C3AED'];
?>
<section class="page-head"><div class="container">
    <p class="crumbs">Home / Green events</p>
    <h1>Green events</h1>
    <p>Clean-ups, tree planting, workshops... Join an event near you and earn green points when you attend.</p>
</div></section>

<section class="block"><div class="container">
    <?php $alertErrors = []; require __DIR__ . '/partials/alerts.php'; ?>

    <div class="ev-toolbar">
        <form class="ev-filters" method="GET" action="index.php" role="search">
            <input type="hidden" name="action" value="events">
            <label class="sr-only" for="ev-q">Search events</label>
            <input id="ev-q" name="q" type="search" maxlength="100" placeholder="Search a title or a place" value="<?= e($q) ?>">
            <label class="sr-only" for="ev-cat">Category</label>
            <select id="ev-cat" name="category">
                <option value="">All categories</option>
                <?php foreach ($categories as $key => $label): ?>
                    <option value="<?= e($key) ?>" <?= $category === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
            <button class="btn btn-primary btn-sm" type="submit"><?= icon('search', 16) ?> Search</button>
        </form>
        <a href="index.php?action=my_tickets" class="btn btn-outline btn-sm"><?= icon('tag', 16) ?> My tickets</a>
    </div>

    <div class="ev-grid">
        <?php foreach ($events as $ev): $c = $catColors[$ev->getCategory()] ?? '#0F766E'; $mine = in_array($ev->getId(), $myEventIds, true); ?>
            <article class="ev-card" style="--ev:<?= e($c) ?>">
                <div class="ev-date">
                    <b><?= e(date('d', strtotime($ev->getEventDate()))) ?></b>
                    <span><?= e(date('M', strtotime($ev->getEventDate()))) ?></span>
                </div>
                <div class="ev-body">
                    <div class="ev-tags">
                        <span class="ev-cat"><?= e($categories[$ev->getCategory()] ?? $ev->getCategory()) ?></span>
                        <span class="ev-pts">+<?= $ev->getPoints() ?> pts</span>
                        <?php if ($mine): ?><span class="tag t-green"><?= icon('check', 12) ?> Registered</span><?php endif; ?>
                    </div>
                    <h3><?= e($ev->getTitle()) ?></h3>
                    <p class="ev-meta"><?= icon('pin', 15) ?> <?= e($ev->getLocation()) ?></p>
                    <p class="ev-meta"><?= icon('clock', 15) ?> <?= e(date('l j F Y · H:i', strtotime($ev->getEventDate()))) ?></p>

                    <?php $pct = $ev->getCapacity() > 0 ? (int) round($ev->getBookedTickets() * 100 / $ev->getCapacity()) : 100; ?>
                    <div class="seats"><i style="width:<?= $pct ?>%"></i></div>
                    <small class="muted"><?= $ev->isFull() ? 'Full' : $ev->getSeatsLeft() . ' seats left' ?> · <?= $ev->getCapacity() ?> places</small>

                    <a href="index.php?action=event&amp;id=<?= $ev->getId() ?>" class="btn <?= $ev->isFull() && !$mine ? 'btn-outline' : 'btn-primary' ?> btn-block">
                        <?= $mine ? 'See my ticket' : ($ev->isFull() ? 'See details' : 'Join this event') ?>
                    </a>
                </div>
            </article>
        <?php endforeach; ?>
    </div>

    <?php if (empty($events)): ?>
        <div class="ev-empty">
            <?= icon('calendar', 40) ?>
            <h3><?= ($q !== '' || $category !== '') ? 'No event matches your search' : 'No upcoming events' ?></h3>
            <p class="muted">Come back soon: the municipality publishes new green events every week.</p>
        </div>
    <?php endif; ?>
</div></section>
<?php
$content = ob_get_clean();
$title = 'Green events - Smart Living';
$activePage = 'events';
require __DIR__ . '/layout.php';
