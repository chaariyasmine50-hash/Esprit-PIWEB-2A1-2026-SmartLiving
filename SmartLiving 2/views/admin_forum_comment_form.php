<?php
// Back office - create / edit a forum comment (with status and image)
// Expects: $editComment (?CommentModel), $allPosts (PostModel[]), $old, $errors, $csrfToken
require_once __DIR__ . '/partials/helpers.php';
require_once __DIR__ . '/partials/forum_ui.php';
$isEdit = $editComment !== null;
ob_start();
?>
<link rel="stylesheet" href="views/assets/css/modules_admin.css">
<link rel="stylesheet" href="views/assets/css/forum.css">
<link rel="stylesheet" href="views/assets/css/forum_admin.css">
<script src="views/assets/js/forum.js" defer></script>

<section class="ph"><div><p class="crumb"><a href="index.php?action=admin_forum&amp;tab=comments">Admin / Forum</a> / <?= $isEdit ? 'Edit' : 'New' ?></p>
    <h1><?= $isEdit ? 'Edit the comment' : 'New comment' ?></h1><?php if ($isEdit): ?><p>by <?= e($editComment->getAuthorName()) ?> · <?= e($editComment->getPostTitle()) ?></p><?php endif; ?></div></section>

<section class="panel fm" style="max-width:820px">
    <?php $alertErrors = $errors ?? []; $flash = null; require __DIR__ . '/partials/alerts.php'; ?>
    <form method="POST" action="index.php?action=<?= $isEdit ? 'admin_forum_comment_edit&amp;id=' . $editComment->getId() : 'admin_forum_comment_create' ?>" enctype="multipart/form-data" novalidate data-validate class="fa-form">
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
        <div class="fa-row2">
            <div class="field"><label for="post_id">Post *</label>
                <?php if ($isEdit): ?>
                    <input id="post_id" value="<?= e($editComment->getPostTitle()) ?>" disabled>
                <?php else: ?>
                    <select id="post_id" name="post_id" data-rules="required"><option value="">Choose a post</option>
                        <?php foreach ($allPosts as $p): ?><option value="<?= $p->getId() ?>" <?= (int) ($old['post_id'] ?? 0) === $p->getId() ? 'selected' : '' ?>><?= e(mb_strimwidth($p->getTitle(), 0, 70, '…')) ?></option><?php endforeach; ?></select>
                <?php endif; ?><small class="err"></small></div>
            <div class="field"><label for="status">Status *</label>
                <select id="status" name="status" data-rules="required">
                    <?php foreach (CommentController::STATUSES as $k => $l): ?><option value="<?= $k ?>" <?= ($old['status'] ?? 'published') === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select><small class="err"></small></div>
        </div>
        <div class="field"><label for="content">Comment *</label>
            <?= fm_emoji_picker() ?>
            <textarea id="content" name="content" rows="5" maxlength="1000" data-rules="required|min:2|max:1000"><?= e($old['content'] ?? '') ?></textarea><small class="err"></small></div>
        <?= fm_image_field('image', $isEdit ? $editComment->getImagePath() : null) ?>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary"><?= icon('check', 16) ?> Save</button>
            <a href="<?= $isEdit ? 'index.php?action=admin_post&amp;id=' . $editComment->getPostId() : 'index.php?action=admin_forum&amp;tab=comments' ?>" class="btn btn-light">Cancel</a>
        </div>
    </form>
</section>
<?php
$content = ob_get_clean();
$title = ($isEdit ? 'Edit the comment' : 'New comment') . ' - Forum';
$activePage = 'forum';
require __DIR__ . '/layout_admin.php';
