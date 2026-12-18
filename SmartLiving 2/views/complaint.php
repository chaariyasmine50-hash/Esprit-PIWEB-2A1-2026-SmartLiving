<?php
// Front office - one complaint: details, progress, conversation, reply, rating
// Expects: $complaint (ComplaintModel), $responses (ResponseModel[]), $categories (array),
//          $errors (array), $old (array), $flash (?array), $csrfToken (string)
require_once __DIR__ . '/partials/helpers.php';
require_once __DIR__ . '/partials/complaint_ui.php';
ob_start();
?>
<link rel="stylesheet" href="views/assets/css/complaints.css">
<script src="views/assets/js/complaints.js" defer></script>
<?php
$steps   = ['open' => 'Sent', 'in_progress' => 'In progress', 'resolved' => 'Resolved', 'closed' => 'Closed'];
$current = array_search($complaint->getStatus(), array_keys($steps), true);
?>
<section class="page-head"><div class="container">
    <p class="crumbs"><a href="index.php?action=complaints">Complaints</a> / <?= e($complaint->getReference()) ?></p>
    <h1><?= e($complaint->getSubject()) ?></h1>
    <p><?= e($categories[$complaint->getCategory()] ?? '') ?><?php if ($complaint->getLocation()): ?> &nbsp;·&nbsp; <?= icon('pin', 16) ?> <?= e($complaint->getLocation()) ?><?php endif; ?></p>
</div></section>

<section class="block"><div class="container">
    <?php $alertErrors = $errors ?? []; require __DIR__ . '/partials/alerts.php'; ?>

    <ol class="progress-steps">
        <?php $i = 0; foreach ($steps as $key => $label): ?>
            <li class="<?= $i < $current ? 'done' : ($i === $current ? 'now' : '') ?>"><span><?= $i < $current ? icon('check', 14) : $i + 1 ?></span><?= e($label) ?></li>
        <?php $i++; endforeach; ?>
    </ol>

    <div class="layout-side">
        <div>
            <div class="card">
                <div class="cp-line"><code><?= e($complaint->getReference()) ?></code> <?= complaint_status_badge($complaint->getStatus()) ?></div>
                <h3 style="margin-top:14px">My complaint</h3>
                <p class="cp-desc"><?= nl2br(e($complaint->getDescription())) ?></p>
                <p class="muted small">Filed on <?= e(date('l j F Y · H:i', strtotime($complaint->getCreatedAt()))) ?></p>
            </div>

            <div class="card">
                <h3>Conversation <small class="muted">(<?= count($responses) ?>)</small></h3>
                <?php $threadAdmin = false; require __DIR__ . '/partials/complaint_thread.php'; ?>

                <?php if (!$complaint->isClosed()): ?>
                    <form method="POST" action="index.php?action=complaint_reply&amp;id=<?= $complaint->getId() ?>" class="reply" novalidate data-validate>
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                        <div class="field">
                            <label for="content"><?= $complaint->getStatus() === 'resolved' ? 'Not satisfied? Reply and the complaint will be reopened' : 'Add a message' ?></label>
                            <textarea id="content" name="content" rows="3" maxlength="2000" data-count="2000" data-rules="required|min:5|max:2000"><?= e($old['content'] ?? '') ?></textarea>
                            <small class="err"></small>
                            <small class="counter muted"></small>
                        </div>
                        <button type="submit" class="btn btn-outline"><?= icon('chat', 16) ?> Send</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>

        <aside class="side-col">
            <?php if ($complaint->getStatus() === 'resolved'): ?>
                <div class="card rate-card">
                    <h3>Rate the answer</h3>
                    <p class="muted small">Are you satisfied with the solution? Your rating closes the complaint.</p>
                    <form method="POST" action="index.php?action=complaint_rate&amp;id=<?= $complaint->getId() ?>" data-rating-form>
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                        <fieldset class="star-input">
                            <legend class="sr-only">Rating</legend>
                            <?php for ($s = 5; $s >= 1; $s--): ?>
                                <input type="radio" id="star<?= $s ?>" name="rating" value="<?= $s ?>">
                                <label for="star<?= $s ?>" title="<?= $s ?> star(s)">★</label>
                            <?php endfor; ?>
                        </fieldset>
                        <small class="err rating-err"></small>
                        <button type="submit" class="btn btn-primary btn-block"><?= icon('star', 16) ?> Send my rating</button>
                    </form>
                </div>
            <?php elseif ($complaint->getSatisfactionRating() !== null): ?>
                <div class="card center">
                    <h3>Your rating</h3>
                    <p class="big-stars"><?= complaint_stars($complaint->getSatisfactionRating()) ?></p>
                    <p class="muted small">Thank you! This complaint is closed.</p>
                </div>
            <?php endif; ?>

            <div class="card">
                <h3>Details</h3>
                <dl class="cp-dl">
                    <dt>Reference</dt><dd><code><?= e($complaint->getReference()) ?></code></dd>
                    <dt>Status</dt><dd><?= complaint_status_badge($complaint->getStatus()) ?></dd>
                    <dt>Category</dt><dd><?= e($categories[$complaint->getCategory()] ?? '') ?></dd>
                    <dt>Messages</dt><dd><?= count($responses) ?></dd>
                </dl>

                <?php if ($complaint->isEditableByCitizen()): ?>
                    <a href="index.php?action=complaint_edit&amp;id=<?= $complaint->getId() ?>" class="btn btn-outline btn-block"><?= icon('edit', 16) ?> Edit</a>
                    <form method="POST" action="index.php?action=complaint_delete" data-confirm="Delete this complaint? This cannot be undone.">
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                        <input type="hidden" name="id" value="<?= $complaint->getId() ?>">
                        <button type="submit" class="btn btn-danger-soft btn-block"><?= icon('trash', 16) ?> Delete</button>
                    </form>
                    <p class="muted small">You can change your complaint until the municipality answers it.</p>
                <?php endif; ?>
            </div>
        </aside>
    </div>
</div></section>
<?php
$content = ob_get_clean();
$title = $complaint->getReference() . ' - Complaints';
$activePage = 'complaints';
require __DIR__ . '/layout.php';
