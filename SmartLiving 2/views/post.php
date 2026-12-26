<?php
// Front office - one discussion with its comments
// Expects: $post (PostModel), $comments (CommentModel[]), $old, $errors, $csrfToken, $ban, $unreadWarnings
require_once __DIR__ . '/partials/helpers.php';
require_once __DIR__ . '/partials/forum_ui.php';
$me       = (int) ($_SESSION['user_id'] ?? 0);
$admin    = ($_SESSION['role'] ?? '') === 'admin';
$isLogged = $me > 0;
$canAct   = $isLogged && empty($ban);
$owner    = $post->getUserId() === $me;
ob_start();
?>
<link rel="stylesheet" href="views/assets/css/modules.css">
<link rel="stylesheet" href="views/assets/css/forum.css">
<script src="views/assets/js/forum.js" defer></script>

<section class="page-head"><div class="container">
    <p class="crumbs"><a href="index.php?action=forum">Forum</a> / <?= e(PostController::TOPICS[$post->getTopic()] ?? '') ?></p>
    <h1>Discussion</h1>
</div></section>

<section class="block fm fm-page-pad"><div class="container" style="max-width:920px">
    <?php $alertErrors = $errors ?? []; require __DIR__ . '/partials/alerts.php'; ?>
    <?= fm_notices($ban, $unreadWarnings) ?>

    <article class="fm-detail">
        <a class="fm-back" href="index.php?action=forum">← Back to discussions</a>
        <div class="fm-meta"><span class="fm-dot"></span><span><?= e(PostController::TOPICS[$post->getTopic()] ?? '') ?></span>
            <?php if ($post->isHidden()): ?><span class="fm-badge-hidden"><?= icon('eye', 12) ?> Hidden by the moderators</span><?php endif; ?></div>
        <h1 dir="auto"><?= e($post->getTitle()) ?></h1>
        <div class="fm-detail-meta">
            <span class="fm-avatar"><?= e($post->getAuthorInitial()) ?></span>
            <div><b><a href="index.php?action=forum_profile&amp;id=<?= $post->getUserId() ?>"><?= e($post->getAuthorName()) ?></a></b>
                <span><?= e(date('d M Y · H:i', strtotime($post->getCreatedAt()))) ?><?= $post->getUpdatedAt() ? ' · edited' : '' ?> · <?= $post->getCommentCount() ?> comment(s)</span></div>
            <?php if ($owner || $admin): ?>
                <div class="fm-actions">
                    <a href="index.php?action=post_edit&amp;id=<?= $post->getId() ?>" class="btn btn-outline btn-sm"><?= icon('edit', 15) ?> Edit</a>
                    <form method="POST" action="index.php?action=post_delete" data-confirm="Delete this post and all its comments?">
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>"><input type="hidden" name="id" value="<?= $post->getId() ?>">
                        <button type="submit" class="btn btn-danger-soft btn-sm"><?= icon('trash', 15) ?> Delete</button>
                    </form>
                </div>
            <?php endif; ?>
        </div>
        <div class="fm-content" dir="auto"><?= e($post->getContent()) ?></div>
        <?php if ($post->getImagePath()): ?>
            <figure class="fm-figure"><a href="<?= e(ForumImage::url($post->getImagePath())) ?>" target="_blank" rel="noopener"><img src="<?= e(ForumImage::url($post->getImagePath())) ?>" alt="Image of the post"></a></figure>
        <?php endif; ?>
        <?php if (!$post->isHidden()): ?>
            <?= fm_reactions('post', $post->getId(), $post->getLikeCount(), $post->getDislikeCount(), $post->getUserReaction(), $csrfToken, $canAct) ?>
        <?php endif; ?>
    </article>

    <section class="fm-comments" id="comments">
        <h2>Comments <span><?= count($comments) ?></span></h2>
        <?php foreach ($comments as $c): $mineC = $c->getUserId() === $me; ?>
            <article class="fm-comment<?= $c->isHidden() ? ' is-hidden' : '' ?>" id="comment-<?= $c->getId() ?>">
                <span class="fm-avatar"><?= e($c->getAuthorInitial()) ?></span>
                <div class="fm-comment-body">
                    <div class="fm-comment-head">
                        <b><a href="index.php?action=forum_profile&amp;id=<?= $c->getUserId() ?>"><?= e($c->getAuthorName()) ?></a></b>
                        <time datetime="<?= e(date('c', strtotime($c->getCreatedAt()))) ?>"><?= e(date('d M Y · H:i', strtotime($c->getCreatedAt()))) ?></time>
                        <?php if ($c->isEdited()): ?><span class="fm-edited">edited</span><?php endif; ?>
                        <?php if ($c->isHidden()): ?><span class="fm-badge-hidden">Hidden by the moderators</span><?php endif; ?>
                    </div>
                    <p dir="auto"><?= e($c->getContent()) ?></p>
                    <?php if ($c->getImagePath()): ?>
                        <a class="fm-comment-img" href="<?= e(ForumImage::url($c->getImagePath())) ?>" target="_blank" rel="noopener"><img src="<?= e(ForumImage::url($c->getImagePath())) ?>" alt="Image of the comment" loading="lazy"></a>
                    <?php endif; ?>
                    <?php if (!$c->isHidden() && !$post->isHidden()): ?>
                        <?= fm_reactions('comment', $c->getId(), $c->getLikeCount(), $c->getDislikeCount(), $c->getUserReaction(), $csrfToken, $canAct) ?>
                    <?php endif; ?>
                    <?php if (($mineC && $canAct) || $admin): ?>
                        <div class="fm-comment-tools">
                            <form method="POST" action="index.php?action=comment_delete" data-confirm="Delete this comment?">
                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>"><input type="hidden" name="id" value="<?= $c->getId() ?>">
                                <button type="submit" class="fm-link-del"><?= icon('trash', 13) ?> Delete</button>
                            </form>
                            <details class="fm-edit">
                                <summary><?= icon('edit', 13) ?> Edit</summary>
                                <form method="POST" action="index.php?action=comment_edit" enctype="multipart/form-data" novalidate data-validate>
                                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>"><input type="hidden" name="id" value="<?= $c->getId() ?>">
                                    <?= fm_emoji_picker() ?>
                                    <div class="field">
                                        <label class="sr-only" for="edit-<?= $c->getId() ?>">Your comment</label>
                                        <textarea id="edit-<?= $c->getId() ?>" name="content" rows="3" maxlength="1000" data-rules="required|min:2|max:1000"><?= e($c->getContent()) ?></textarea>
                                        <small class="err"></small>
                                    </div>
                                    <?= fm_image_field('edit-img-' . $c->getId(), $c->getImagePath()) ?>
                                    <button type="submit" class="btn btn-primary btn-sm"><?= icon('check', 15) ?> Save</button>
                                </form>
                            </details>
                        </div>
                    <?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>
        <?php if (empty($comments)): ?>
            <div class="fm-empty"><h3>Start the conversation</h3><p>No comment yet. Be the first to answer!</p></div>
        <?php endif; ?>

        <?php if ($canAct && !$post->isHidden()): ?>
            <form method="POST" action="index.php?action=comment_add&amp;id=<?= $post->getId() ?>" class="fm-form" enctype="multipart/form-data" novalidate data-validate>
                <h3>Add a comment</h3>
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <?= fm_emoji_picker() ?>
                <div class="field">
                    <label for="content" class="sr-only">Your comment</label>
                    <textarea id="content" name="content" rows="4" maxlength="1000" placeholder="Share your idea with the community…" data-rules="required|min:2|max:1000"><?= e($old['content'] ?? '') ?></textarea>
                    <small class="err"></small>
                </div>
                <?= fm_image_field('comment-image', null) ?>
                <button type="submit" class="btn btn-primary"><?= icon('chat', 16) ?> Comment</button>
            </form>
        <?php elseif (!$isLogged): ?>
            <div class="fm-login">Join the conversation: <a href="index.php?action=login">Log in</a> or <a href="index.php?action=register">create an account</a>.</div>
        <?php endif; ?>
    </section>
</div></section>
<?php
$content = ob_get_clean();
$title = $post->getTitle() . ' - Forum';
$titleIsUserContent = true;
$activePage = 'forum';
require __DIR__ . '/layout.php';
