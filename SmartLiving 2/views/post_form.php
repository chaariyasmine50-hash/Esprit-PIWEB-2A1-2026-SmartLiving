<?php
// Front office - new post / edit my post
require_once __DIR__ . '/partials/helpers.php';
ob_start();
$isEdit = $editPost !== null;
?>
<link rel="stylesheet" href="views/assets/css/modules.css">

<section class="page-head"><div class="container">
    <p class="crumbs"><a href="index.php?action=forum">Forum</a> / <?= $isEdit ? 'Edit' : 'New' ?></p>
    <h1><?= $isEdit ? 'Edit my post' : 'New post' ?></h1>
    <p>Be respectful and stay on topic. Each new post gives you <?= PostController::POST_POINTS ?> green points.</p>
</div></section>

<section class="block"><div class="container m-narrow">
    <div class="card">
        <?php $alertErrors = $errors ?? []; $flash = null; require __DIR__ . '/partials/alerts.php'; ?>
        <form method="POST" action="index.php?action=<?= $isEdit ? 'post_edit&amp;id=' . $editPost->getId() : 'post_create' ?>" novalidate data-validate>
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <div class="field">
                <label for="title">Title *</label>
                <input id="title" name="title" maxlength="150" value="<?= e($old['title'] ?? '') ?>" data-rules="required|min:5|max:150">
                <small class="err"></small>
            </div>
            <div class="field">
                <label for="topic">Topic *</label>
                <select id="topic" name="topic" data-rules="required">
                    <option value="">Choose a topic</option>
                    <?php foreach (PostController::TOPICS as $k => $l): ?><option value="<?= $k ?>" <?= ($old['topic'] ?? '') === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
                </select>
                <small class="err"></small>
            </div>
            <div class="field">
                <label for="content">Message *</label>
                <textarea id="content" name="content" rows="8" maxlength="5000" data-rules="required|min:10|max:5000"><?= e($old['content'] ?? '') ?></textarea>
                <small class="err"></small>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary"><?= icon('check', 18) ?> <?= $isEdit ? 'Save' : 'Publish' ?></button>
                <a href="<?= $isEdit ? 'index.php?action=post&amp;id=' . $editPost->getId() : 'index.php?action=forum' ?>" class="btn btn-outline">Cancel</a>
            </div>
        </form>
    </div>
</div></section>
<?php
$content = ob_get_clean();
$title = ($isEdit ? 'Edit post' : 'New post') . ' - Forum';
$activePage = 'forum';
require __DIR__ . '/layout.php';
