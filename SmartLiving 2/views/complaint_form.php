<?php
// Front office - file a new complaint / edit it (only while the municipality has not answered)
// Expects: $editComplaint (?ComplaintModel), $categories (array), $errors (array), $old (array), $csrfToken (string)
require_once __DIR__ . '/partials/helpers.php';
ob_start();
?>
<link rel="stylesheet" href="views/assets/css/complaints.css">
<script src="views/assets/js/complaints.js" defer></script>
<?php
$isEdit = $editComplaint !== null;
$formAction = $isEdit ? 'index.php?action=complaint_edit&amp;id=' . $editComplaint->getId() : 'index.php?action=complaint_create';
?>
<section class="page-head"><div class="container">
    <p class="crumbs"><a href="index.php?action=complaints">Complaints</a> / <?= $isEdit ? e($editComplaint->getReference()) : 'New' ?></p>
    <h1><?= $isEdit ? 'Edit my complaint' : 'File a complaint' ?></h1>
    <p>Describe the problem precisely: the municipality will answer you in your space.</p>
</div></section>

<section class="block"><div class="container">
    <div class="layout-side">
        <div class="card">
            <?php $alertErrors = $errors ?? []; $flash = null; require __DIR__ . '/partials/alerts.php'; ?>

            <form method="POST" action="<?= $formAction ?>" novalidate data-validate>
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

                <div class="field">
                    <label for="subject">Subject *</label>
                    <input id="subject" name="subject" maxlength="150" placeholder="E.g. Street light broken in my street"
                           value="<?= e($old['subject'] ?? '') ?>" data-rules="required|min:5|max:150">
                    <small class="err"></small>
                </div>
                <div class="row2">
                    <div class="field">
                        <label for="category">Category *</label>
                        <select id="category" name="category" data-rules="required">
                            <option value="">Choose a category</option>
                            <?php foreach ($categories as $key => $label): ?>
                                <option value="<?= e($key) ?>" <?= ($old['category'] ?? '') === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <small class="err"></small>
                    </div>
                    <div class="field">
                        <label for="location">Location</label>
                        <input id="location" name="location" maxlength="150" placeholder="Street, neighbourhood, city"
                               value="<?= e($old['location'] ?? '') ?>" data-rules="max:150">
                        <small class="err"></small>
                    </div>
                </div>
                <div class="field">
                    <label for="description">Description *</label>
                    <textarea id="description" name="description" rows="7" maxlength="2000" data-count="2000"
                              placeholder="What happened, since when, where exactly..." data-rules="required|min:20|max:2000"><?= e($old['description'] ?? '') ?></textarea>
                    <small class="err"></small>
                    <small class="counter muted"></small>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary"><?= icon('check', 18) ?> <?= $isEdit ? 'Save changes' : 'Send my complaint' ?></button>
                    <a href="<?= $isEdit ? 'index.php?action=complaint&amp;id=' . $editComplaint->getId() : 'index.php?action=complaints' ?>" class="btn btn-outline">Cancel</a>
                </div>
            </form>
        </div>

        <aside class="side-col">
            <div class="card cp-help">
                <h3>How it works</h3>
                <ol class="cp-steps">
                    <li><b>You send</b> your complaint and receive a reference number.</li>
                    <li><b>The municipality answers</b> you here. You can reply in the conversation.</li>
                    <li><b>Resolved:</b> you rate the answer from 1 to 5 stars and the complaint is closed.</li>
                </ol>
                <p class="muted small">You can edit or delete your complaint until the municipality answers it. Maximum <?= ComplaintController::MAX_ACTIVE ?> complaints in progress at the same time.</p>
            </div>
        </aside>
    </div>
</div></section>
<?php
$content = ob_get_clean();
$title = ($isEdit ? 'Edit complaint' : 'New complaint') . ' - Smart Living';
$activePage = 'complaints';
require __DIR__ . '/layout.php';
