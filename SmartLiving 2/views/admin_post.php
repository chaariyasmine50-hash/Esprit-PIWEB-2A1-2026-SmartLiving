<?php
// Back office - one post and its comments (moderation)
require_once __DIR__ . '/partials/helpers.php';
ob_start();
?>
<link rel="stylesheet" href="views/assets/css/modules_admin.css">

<section class="ph">
    <div><p class="crumb"><a href="index.php?action=admin_forum">Admin / Forum</a> / Post</p><h1><?= e($post->getTitle()) ?></h1><p>by <?= e($post->getAuthorName()) ?> · <?= e(date('d M Y H:i', strtotime($post->getCreatedAt()))) ?></p></div>
    <form method="POST" action="index.php?action=post_delete" data-confirm="Delete this post and its comments?">
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>"><input type="hidden" name="id" value="<?= $post->getId() ?>"><input type="hidden" name="back" value="admin">
        <button type="submit" class="btn btn-light danger-txt"><?= icon('trash', 16) ?> Delete the post</button>
    </form>
</section>

<?php $alertErrors = []; require __DIR__ . '/partials/alerts.php'; ?>

<section class="panel"><p class="m-desc"><?= nl2br(e($post->getContent())) ?></p></section>

<section class="panel">
    <h3>Comments <small class="muted">(<?= count($comments) ?>)</small></h3>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Comment</th><th>Author</th><th>Date</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($comments as $c): ?>
                <tr>
                    <td><?= nl2br(e($c->getContent())) ?></td>
                    <td><?= e($c->getAuthorName()) ?></td>
                    <td class="nowrap"><?= e(date('d M Y H:i', strtotime($c->getCreatedAt()))) ?></td>
                    <td><form method="POST" action="index.php?action=comment_delete" class="inline" data-confirm="Delete this comment?">
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>"><input type="hidden" name="id" value="<?= $c->getId() ?>"><input type="hidden" name="back" value="admin">
                        <button type="submit" class="icon-btn d" title="Delete"><?= icon('trash', 16) ?></button>
                    </form></td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($comments)): ?><tr><td colspan="4" class="empty">No comment.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php
$content = ob_get_clean();
$title = 'Forum post';
$activePage = 'forum';
require __DIR__ . '/layout_admin.php';
