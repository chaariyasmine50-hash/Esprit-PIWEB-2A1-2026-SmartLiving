<?php
// Front office - community forum
require_once __DIR__ . '/partials/helpers.php';
require_once __DIR__ . '/partials/module_ui.php';
ob_start();
?>
<link rel="stylesheet" href="views/assets/css/modules.css">

<section class="page-head"><div class="container">
    <p class="crumbs">Home / Forum</p>
    <h1>Community forum</h1>
    <p>Share ideas, ask questions and discuss with the other citizens of your city.</p>
</div></section>

<section class="block"><div class="container">
    <?php $alertErrors = []; require __DIR__ . '/partials/alerts.php'; ?>

    <div class="m-toolbar">
        <form class="m-search" method="GET" action="index.php" role="search">
            <input type="hidden" name="action" value="forum">
            <input name="q" type="search" maxlength="100" placeholder="Search a discussion…" value="<?= e($q) ?>" aria-label="Search">
            <select name="topic" aria-label="Topic">
                <option value="">All topics</option>
                <?php foreach (PostController::TOPICS as $k => $l): ?><option value="<?= $k ?>" <?= $topic === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
            </select>
            <button class="btn btn-outline btn-sm" type="submit"><?= icon('search', 16) ?> Search</button>
            <a class="btn btn-sm <?= $mine ? 'btn-primary' : 'btn-outline' ?>" href="index.php?action=forum<?= $mine ? '' : '&amp;mine=1' ?>">My posts</a>
        </form>
        <a href="index.php?action=post_create" class="btn btn-primary"><?= icon('plus', 18) ?> New post</a>
    </div>

    <?php if (empty($posts)): ?>
        <div class="card m-empty"><?= icon('chat', 34) ?><h3>No discussion found</h3><p class="muted">Start the first one!</p></div>
    <?php else: ?>
        <div class="m-list">
            <?php foreach ($posts as $p): ?>
                <a class="m-item" href="index.php?action=post&amp;id=<?= $p->getId() ?>">
                    <div class="m-ic" style="background:#F3E8FF;color:#7C3AED"><?= icon('chat', 20) ?></div>
                    <div class="m-main">
                        <div class="m-line"><span class="m-cat"><?= e(PostController::TOPICS[$p->getTopic()] ?? 'Other') ?></span></div>
                        <h3><?= e($p->getTitle()) ?></h3>
                        <p class="muted small"><?= e($p->getExcerpt()) ?></p>
                        <p class="muted small"><?= icon('user', 13) ?> <?= e($p->getAuthorName()) ?> · <?= e(date('d M Y', strtotime($p->getCreatedAt()))) ?></p>
                    </div>
                    <div class="m-side"><span class="m-count"><?= icon('chat', 15) ?> <?= $p->getCommentCount() ?></span></div>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div></section>
<?php
$content = ob_get_clean();
$title = 'Forum - Smart Living';
$activePage = 'forum';
require __DIR__ . '/layout.php';
