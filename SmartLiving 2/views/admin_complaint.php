<?php
// Back office - one complaint: conversation, answer (normal or final), status & priority
// Expects: $user (UserModel), $complaint (ComplaintModel), $responses (ResponseModel[]), $categories, $statuses, $priorities,
//          $errors (array), $old (array), $flash (?array), $csrfToken (string)
require_once __DIR__ . '/partials/helpers.php';
require_once __DIR__ . '/partials/complaint_ui.php';
ob_start();
?>
<link rel="stylesheet" href="views/assets/css/complaints.css">
<link rel="stylesheet" href="views/assets/css/complaints_admin.css">
<script src="views/assets/js/complaints.js" defer></script>

<section class="ph">
    <div>
        <p class="crumb"><a href="index.php?action=admin_complaints">Admin / Complaints</a> / <?= e($complaint->getReference()) ?></p>
        <h1><?= e($complaint->getSubject()) ?></h1>
        <p><?= complaint_status_badge($complaint->getStatus()) ?> &nbsp; <?= complaint_priority_badge($complaint->getPriority()) ?> &nbsp; <?= e($categories[$complaint->getCategory()] ?? '') ?></p>
    </div>
    <a href="index.php?action=admin_complaints" class="btn btn-light">Back to complaints</a>
</section>

<?php $alertErrors = $errors ?? []; require __DIR__ . '/partials/alerts.php'; ?>

<div class="cpa-grid">
    <div>
        <section class="panel">
            <h3>Complaint</h3>
            <p class="cp-desc"><?= nl2br(e($complaint->getDescription())) ?></p>
            <p class="muted small">
                <?php if ($complaint->getLocation()): ?><?= icon('pin', 14) ?> <?= e($complaint->getLocation()) ?> · <?php endif; ?>
                Filed on <?= e(date('d M Y · H:i', strtotime($complaint->getCreatedAt()))) ?>
            </p>
        </section>

        <section class="panel">
            <h3>Conversation <small class="muted">(<?= count($responses) ?>)</small></h3>
            <?php $threadAdmin = true; require __DIR__ . '/partials/complaint_thread.php'; ?>

            <?php if (!$complaint->isClosed()): ?>
                <form method="POST" action="index.php?action=admin_complaint_respond&amp;id=<?= $complaint->getId() ?>" class="reply" novalidate data-validate>
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <div class="field">
                        <label for="content">Answer the citizen *</label>
                        <textarea id="content" name="content" rows="4" maxlength="2000" data-count="2000" data-rules="required|min:5|max:2000"
                                  placeholder="Explain what the municipality is doing about it…"><?= e($old['content'] ?? '') ?></textarea>
                        <small class="err"></small>
                        <small class="counter muted"></small>
                    </div>
                    <label class="check-line">
                        <input type="checkbox" name="is_final" value="1" <?= ($old['is_final'] ?? '') === '1' ? 'checked' : '' ?>>
                        <span><b>Final answer</b> – the problem is solved: the complaint becomes <em>Resolved</em> and the citizen can rate it.</span>
                    </label>
                    <button type="submit" class="btn btn-primary"><?= icon('mail', 16) ?> Send the answer</button>
                </form>
            <?php else: ?>
                <p class="cp-closed"><?= icon('lock', 16) ?> This complaint is closed<?= $complaint->getSatisfactionRating() !== null ? ': the citizen rated the answer ' . complaint_stars($complaint->getSatisfactionRating()) : '' ?>.</p>
            <?php endif; ?>
        </section>
    </div>

    <aside>
        <section class="panel">
            <h3>Citizen</h3>
            <p><b><?= e($complaint->getUserName()) ?></b><br><small class="muted"><?= e($complaint->getUserEmail()) ?></small></p>
        </section>

        <section class="panel">
            <h3>Status &amp; priority</h3>
            <form method="POST" action="index.php?action=admin_complaint_update&amp;id=<?= $complaint->getId() ?>">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <div class="field">
                    <label for="status">Status</label>
                    <select id="status" name="status">
                        <?php foreach ($statuses as $key => $label): ?>
                            <option value="<?= e($key) ?>" <?= $complaint->getStatus() === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="priority">Priority</label>
                    <select id="priority" name="priority">
                        <?php foreach ($priorities as $key => $label): ?>
                            <option value="<?= e($key) ?>" <?= $complaint->getPriority() === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="btn btn-light btn-block"><?= icon('check', 16) ?> Update</button>
            </form>
            <p class="muted small">"Resolved" and "Closed" need a final answer first.</p>
        </section>

        <section class="panel">
            <h3>Danger zone</h3>
            <form method="POST" action="index.php?action=admin_complaint_delete" data-confirm="Delete this complaint and all its messages?">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="id" value="<?= $complaint->getId() ?>">
                <button type="submit" class="btn btn-light btn-block danger-txt"><?= icon('trash', 16) ?> Delete the complaint</button>
            </form>
        </section>
    </aside>
</div>
<?php
$content = ob_get_clean();
$title = $complaint->getReference() . ' - Complaints';
$activePage = 'complaints';
require __DIR__ . '/layout_admin.php';
