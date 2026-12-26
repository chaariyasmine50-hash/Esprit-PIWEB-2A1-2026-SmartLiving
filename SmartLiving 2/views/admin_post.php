<?php
// Back office - one post with all its comments (moderation)
// Expects: $post (PostModel), $comments (CommentModel[]), $csrfToken
require_once __DIR__ . '/partials/helpers.php';
require_once __DIR__ . '/../services/ForumImage.php';
ob_start();
$back = 'admin_post:' . $post->getId();
$statusBadge = static fn(string $s): string => '<span class="fa-status fa-' . $s . '">' . ($s === 'hidden' ? 'Hidden' : 'Published') . '</span>';
?>
<link rel="stylesheet" href="views/assets/css/modules_admin.css">
<link rel="stylesheet" href="views/assets/css/forum_admin.css">

<section class="ph">
    <div><p class="crumb"><a href="index.php?action=admin_forum">Admin / Forum</a> / Post</p><h1><?= e($post->getTitle()) ?></h1>
        <p>by <?= e($post->getAuthorName()) ?> · <?= e(date('d M Y H:i', strtotime($post->getCreatedAt()))) ?> · <?= e(PostController::TOPICS[$post->getTopic()] ?? '') ?> · <?= $statusBadge($post->getStatus()) ?></p></div>
    <div class="fa-ph-actions">
        <a href="index.php?action=post&amp;id=<?= $post->getId() ?>" class="btn btn-light"><?= icon('eye', 16) ?> View on the site</a>
        <a href="index.php?action=admin_forum_post_edit&amp;id=<?= $post->getId() ?>" class="btn btn-light"><?= icon('edit', 16) ?> Edit</a>
        <form method="POST" action="index.php?action=admin_post_status" class="inline">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>"><input type="hidden" name="id" value="<?= $post->getId() ?>"><input type="hidden" name="back" value="<?= $back ?>">
            <input type="hidden" name="status" value="<?= $post->isHidden() ? 'published' : 'hidden' ?>">
            <button type="submit" class="btn btn-light"><?= icon($post->isHidden() ? 'unlock' : 'lock', 16) ?> <?= $post->isHidden() ? 'Publish' : 'Hide' ?></button>
        </form>
        <form method="POST" action="index.php?action=post_delete" class="inline" data-confirm="Delete this post and its comments?">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>"><input type="hidden" name="id" value="<?= $post->getId() ?>"><input type="hidden" name="back" value="admin">
            <button type="submit" class="btn btn-light danger-txt"><?= icon('trash', 16) ?> Delete</button>
        </form>
    </div>
</section>

<?php $alertErrors = []; require __DIR__ . '/partials/alerts.php'; ?>

<section class="panel fa-post">
    <p class="m-desc"><?= nl2br(e($post->getContent())) ?></p>
    <?php if ($post->getImagePath()): ?><img class="fa-img" src="<?= e(ForumImage::url($post->getImagePath())) ?>" alt="Image of the post"><?php endif; ?>
    <p class="muted">👍 <?= $post->getLikeCount() ?> · 👎 <?= $post->getDislikeCount() ?></p>
</section>

<section class="panel">
    <div class="hd"><h3>Comments <small class="muted">(<?= count($comments) ?>)</small></h3>
        <a href="index.php?action=admin_forum_comment_create&amp;post=<?= $post->getId() ?>" class="btn btn-light btn-sm"><?= icon('plus', 14) ?> Add a comment</a></div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Comment</th><th>Author</th><th>Status</th><th>👍 / 👎</th><th>Date</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($comments as $c): ?>
                <tr class="<?= $c->isHidden() ? 'fa-row-hidden' : '' ?>">
                    <td><?= nl2br(e($c->getContent())) ?><?php if ($c->getImagePath()): ?><br><img class="fa-thumb" src="<?= e(ForumImage::url($c->getImagePath())) ?>" alt="Image of the comment"><?php endif; ?></td>
                    <td><?= e($c->getAuthorName()) ?></td>
                    <td><?= $statusBadge($c->getStatus()) ?></td>
                    <td class="nowrap"><?= $c->getLikeCount() ?> / <?= $c->getDislikeCount() ?></td>
                    <td class="nowrap"><?= e(date('d M Y H:i', strtotime($c->getCreatedAt()))) ?></td>
                    <td><div class="acts">
                        <a href="index.php?action=admin_forum_comment_edit&amp;id=<?= $c->getId() ?>" class="icon-btn" title="Edit"><?= icon('edit', 16) ?></a>
                        <form method="POST" action="index.php?action=admin_comment_status" class="inline">
                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>"><input type="hidden" name="id" value="<?= $c->getId() ?>"><input type="hidden" name="back" value="<?= $back ?>">
                            <input type="hidden" name="status" value="<?= $c->isHidden() ? 'published' : 'hidden' ?>">
                            <button type="submit" class="icon-btn" title="<?= $c->isHidden() ? 'Publish' : 'Hide' ?>"><?= icon($c->isHidden() ? 'unlock' : 'lock', 16) ?></button>
                        </form>
                        <form method="POST" action="index.php?action=comment_delete" class="inline" data-confirm="Delete this comment?">
                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>"><input type="hidden" name="id" value="<?= $c->getId() ?>"><input type="hidden" name="back" value="<?= $back ?>">
                            <button type="submit" class="icon-btn d" title="Delete"><?= icon('trash', 16) ?></button>
                        </form>
                    </div></td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($comments)): ?><tr><td colspan="6" class="empty">No comment.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php
$content = ob_get_clean();
$title = 'Forum post';
$activePage = 'forum';
require __DIR__ . '/layout_admin.php';
