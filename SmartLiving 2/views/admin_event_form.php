<?php
// Back office - create / edit a green event
// Expects: $user (UserModel), $editEvent (?GreenEventModel), $categories (array), $errors (array), $old (array), $csrfToken (string)
require_once __DIR__ . '/partials/helpers.php';
ob_start();
?>
<link rel="stylesheet" href="views/assets/css/green_events_admin.css">
<script src="views/assets/js/green_events.js" defer></script>
<?php
$isEdit = $editEvent !== null;
$action = $isEdit ? 'index.php?action=admin_event_edit&amp;id=' . $editEvent->getId() : 'index.php?action=admin_event_create';
?>
<div class="ph">
    <div>
        <p class="crumb">Admin / Green events / <?= $isEdit ? 'Edit' : 'New' ?></p>
        <h1><?= $isEdit ? 'Edit event' : 'Add an event' ?></h1>
        <p>Citizens see the event in the front office and can register with up to 5 tickets.</p>
    </div>
    <a href="index.php?action=admin_events" class="btn btn-light">Back to events</a>
</div>

<div class="grid-form">
    <div class="panel">
        <h3><?= $isEdit ? e($editEvent->getTitle()) : 'Event information' ?></h3>
        <p class="sub">Fields with * are required.</p>
        <?php $alertErrors = $errors ?? []; $flash = null; require __DIR__ . '/partials/alerts.php'; ?>

        <form method="POST" action="<?= $action ?>" novalidate data-validate>
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

            <div class="field">
                <label for="title">Title *</label>
                <input id="title" name="title" maxlength="150" value="<?= e($old['title'] ?? '') ?>" data-rules="required|min:3|max:150">
                <small class="err"></small>
            </div>
            <div class="field">
                <label for="description">Description</label>
                <textarea id="description" name="description" maxlength="1000" data-rules="max:1000"><?= e($old['description'] ?? '') ?></textarea>
                <small class="err"></small>
            </div>
            <div class="row2">
                <div class="field">
                    <label for="category">Category *</label>
                    <select id="category" name="category" data-rules="required">
                        <?php foreach ($categories as $key => $label): ?>
                            <option value="<?= e($key) ?>" <?= ($old['category'] ?? '') === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <small class="err"></small>
                </div>
                <div class="field">
                    <label for="location">Location *</label>
                    <input id="location" name="location" maxlength="150" value="<?= e($old['location'] ?? '') ?>" data-rules="required|min:3|max:150">
                    <small class="err"></small>
                </div>
            </div>
            <div class="row2">
                <div class="field">
                    <label for="event_date">Date and time *</label>
                    <input type="datetime-local" id="event_date" name="event_date" value="<?= e($old['event_date'] ?? '') ?>"
                           data-ev-rules="required|<?= $isEdit ? 'datetime' : 'future' ?>">
                    <small class="err"></small>
                </div>
                <div class="field">
                    <label for="capacity">Capacity (seats) *</label>
                    <input id="capacity" name="capacity" inputmode="numeric" value="<?= e($old['capacity'] ?? '') ?>"
                           data-ev-rules="required|range:<?= $isEdit ? max(1, $editEvent->getBookedTickets()) : 1 ?>:9999">
                    <small class="err"></small>
                </div>
            </div>
            <div class="row2">
                <div class="field">
                    <label for="points">Green points for attending *</label>
                    <input id="points" name="points" inputmode="numeric" value="<?= e($old['points'] ?? '') ?>" data-ev-rules="required|range:0:500">
                    <small class="err"></small>
                </div>
                <?php if ($isEdit): ?>
                    <div class="field">
                        <label for="status">Status *</label>
                        <select id="status" name="status" data-rules="required">
                            <option value="active" <?= ($old['status'] ?? '') === 'active' ? 'selected' : '' ?>>Active</option>
                            <option value="cancelled" <?= ($old['status'] ?? '') === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                        </select>
                        <small class="err"></small>
                    </div>
                <?php endif; ?>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary"><?= icon('check', 18) ?> <?= $isEdit ? 'Save changes' : 'Create event' ?></button>
                <a href="index.php?action=admin_events" class="btn btn-light">Cancel</a>
            </div>
        </form>
    </div>

    <div class="panel">
        <h3>Rules</h3>
        <p class="sub">Business rules of the module</p>
        <div class="ai"><?= icon('calendar', 18) ?><div><b>Date</b><br>A new event must be in the future.</div></div>
        <div class="ai" style="background:#E7F6EC;color:#14532D"><?= icon('users', 18) ?><div><b>Capacity</b><br>It cannot be lower than the tickets already booked<?= $isEdit ? ' (' . $editEvent->getBookedTickets() . ' now)' : '' ?>.</div></div>
        <div class="ai" style="background:#FFF7E6;color:#7C2D12"><?= icon('star', 18) ?><div><b>Green points</b><br>Given to a participant when you mark them as present.</div></div>
        <div class="ai" style="background:#FDECEC;color:#7F1D1D"><?= icon('ban', 18) ?><div><b>Cancel</b><br>A cancelled event stays in the list but nobody can register anymore.</div></div>
    </div>
</div>
<?php
$content = ob_get_clean();
$title = $isEdit ? 'Edit event' : 'Add event';
$activePage = 'events';
require __DIR__ . '/layout_admin.php';
