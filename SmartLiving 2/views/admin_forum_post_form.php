<?php
// Back office - create / edit a forum post (with status and image)
// Expects: $editPost (?PostModel), $old, $errors, $csrfToken
require_once __DIR__ . '/partials/helpers.php';
require_once __DIR__ . '/partials/forum_ui.php';
$isEdit = $editPost !== null;
ob_start();
?>
<link rel="stylesheet" href="views/assets/css/modules_admin.css">
<link rel="stylesheet" href="views/assets/css/forum.css">
<link rel="stylesheet" href="views/assets/css/forum_admin.css">
<script src="views/assets/js/forum.js" defer></script>

<section class="ph"><div><p class="crumb"><a href="index.php?action=admin_forum">Admin / Forum</a> / <?= $isEdit ? 'Edit' : 'New' ?></p>
    <h1><?= $isEdit ? 'Edit the post' : 'New post' ?></h1><?php if ($isEdit): ?><p>by <?= e($editPost->getAuthorName()) ?></p><?php endif; ?></div></section>

<section class="panel fm" style="max-width:820px">
    <?php $alertErrors = $errors ?? []; $flash = null; require __DIR__ . '/partials/alerts.php'; ?>
    <form method="POST" action="index.php?action=<?= $isEdit ? 'admin_forum_post_edit&amp;id=' . $editPost->getId() : 'admin_forum_post_create' ?>" enctype="multipart/form-data" novalidate data-validate class="fa-form">
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
        <div class="field"><label for="title">Title *</label>
            <input id="title" name="title" maxlength="150" value="<?= e($old['title'] ?? '') ?>" data-rules="required|min:5|max:150"><small class="err"></small></div>
        <div class="fa-row2">
            <div class="field"><label for="topic">Topic *</label>
                <select id="topic" name="topic" data-rules="required"><option value="">Choose a topic</option>
                    <?php foreach (PostController::TOPICS as $k => $l): ?><option value="<?= $k ?>" <?= ($old['topic'] ?? '') === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select><small class="err"></small></div>
            <div class="field"><label for="status">Status *</label>
                <select id="status" name="status" data-rules="required">
                    <?php foreach (PostController::STATUSES as $k => $l): ?><option value="<?= $k ?>" <?= ($old['status'] ?? 'published') === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select><small class="err"></small></div>
        </div>
        <div class="field"><label for="content">Message *</label>
            <?= fm_emoji_picker() ?>
            <textarea id="content" name="content" rows="8" maxlength="5000" data-rules="required|min:10|max:5000"><?= e($old['content'] ?? '') ?></textarea><small class="err"></small></div>
        <?= fm_image_field('image', $isEdit ? $editPost->getImagePath() : null) ?>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary"><?= icon('check', 16) ?> <?= $isEdit ? 'Save' : 'Publish' ?></button>
            <a href="<?= $isEdit ? 'index.php?action=admin_post&amp;id=' . $editPost->getId() : 'index.php?action=admin_forum' ?>" class="btn btn-light">Cancel</a>
        </div>
    </form>
</section>
<?php
$content = ob_get_clean();
$title = ($isEdit ? 'Edit the post' : 'New post') . ' - Forum';
$activePage = 'forum';
require __DIR__ . '/layout_admin.php';
