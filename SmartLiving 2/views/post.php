<?php
// Front office - one forum post and its comments
require_once __DIR__ . '/partials/helpers.php';
ob_start();
$me = (int) $_SESSION['user_id'];
$admin = ($_SESSION['role'] ?? '') === 'admin';
?>
<link rel="stylesheet" href="views/assets/css/modules.css">

<section class="page-head"><div class="container">
    <p class="crumbs"><a href="index.php?action=forum">Forum</a> / <?= e(PostController::TOPICS[$post->getTopic()] ?? 'Other') ?></p>
    <h1><?= e($post->getTitle()) ?></h1>
    <p><?= icon('user', 16) ?> <?= e($post->getAuthorName()) ?> · <?= e(date('d M Y · H:i', strtotime($post->getCreatedAt()))) ?><?= $post->getUpdatedAt() ? ' · edited' : '' ?></p>
</div></section>

<section class="block"><div class="container m-narrow">
    <?php $alertErrors = $errors ?? []; require __DIR__ . '/partials/alerts.php'; ?>

    <div class="card">
        <p class="m-desc"><?= nl2br(e($post->getContent())) ?></p>
        <?php if ($post->getUserId() === $me || $admin): ?>
            <div class="form-actions">
                <?php if ($post->getUserId() === $me): ?><a class="btn btn-outline btn-sm" href="index.php?action=post_edit&amp;id=<?= $post->getId() ?>"><?= icon('edit', 15) ?> Edit</a><?php endif; ?>
                <form method="POST" action="index.php?action=post_delete" data-confirm="Delete this post and all its comments?">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>"><input type="hidden" name="id" value="<?= $post->getId() ?>">
                    <button type="submit" class="btn btn-danger-soft btn-sm"><?= icon('trash', 15) ?> Delete</button>
                </form>
            </div>
        <?php endif; ?>
    </div>

    <div class="card">
        <h3>Comments <small class="muted">(<?= count($comments) ?>)</small></h3>
        <ul class="m-comments">
            <?php foreach ($comments as $c): ?>
                <li>
                    <span class="avatar"><?= e(strtoupper(mb_substr($c->getAuthorName(), 0, 1))) ?></span>
                    <div>
                        <b><?= e($c->getAuthorName()) ?></b> <small class="muted"><?= e(date('d M Y · H:i', strtotime($c->getCreatedAt()))) ?></small>
                        <p><?= nl2br(e($c->getContent())) ?></p>
                        <?php if ($c->getUserId() === $me || $admin): ?>
                            <form method="POST" action="index.php?action=comment_delete" data-confirm="Delete this comment?">
                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>"><input type="hidden" name="id" value="<?= $c->getId() ?>">
                                <button type="submit" class="link-del"><?= icon('trash', 13) ?> Delete</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </li>
            <?php endforeach; ?>
            <?php if (empty($comments)): ?><li class="muted">No comment yet. Be the first to answer!</li><?php endif; ?>
        </ul>
        <form method="POST" action="index.php?action=comment_add&amp;id=<?= $post->getId() ?>" class="m-reply" novalidate data-validate>
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <div class="field">
                <label for="content">Your comment</label>
                <textarea id="content" name="content" rows="3" maxlength="1000" data-rules="required|min:2|max:1000"><?= e($old['content'] ?? '') ?></textarea>
                <small class="err"></small>
            </div>
            <button type="submit" class="btn btn-primary"><?= icon('chat', 16) ?> Comment</button>
        </form>
    </div>
</div></section>
<?php
$content = ob_get_clean();
$title = $post->getTitle() . ' - Forum';
$activePage = 'forum';
require __DIR__ . '/layout.php';
