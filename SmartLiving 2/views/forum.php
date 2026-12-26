<?php
// Front office - community forum: statistics + discussions (3 columns)
// Expects: $posts (PostModel[]), $stats, $q, $topic, $sort, $mine, $csrfToken, $ban, $unreadWarnings
require_once __DIR__ . '/partials/helpers.php';
require_once __DIR__ . '/partials/forum_ui.php';
$isLogged  = !empty($_SESSION['user_id']);
$canReact  = $isLogged && empty($ban);
ob_start();
?>
<link rel="stylesheet" href="views/assets/css/modules.css">
<link rel="stylesheet" href="views/assets/css/forum.css">
<script src="views/assets/js/forum.js" defer></script>

<section class="page-head"><div class="container">
    <p class="crumbs">Home / Forum</p>
    <h1>Community forum</h1>
    <p>Share ideas, ask questions and discuss with the other citizens of your city.</p>
    <div class="hero-actions">
        <a href="index.php?action=post_create" class="btn btn-primary"><?= icon('plus', 18) ?> New post</a>
        <?php if ($isLogged): ?><a href="index.php?action=forum_warnings" class="btn btn-outline-light"><?= icon('bell', 16) ?> My warnings<?= $unreadWarnings > 0 ? ' (' . $unreadWarnings . ')' : '' ?></a><?php endif; ?>
    </div>
</div></section>

<section class="block fm"><div class="container">
    <div class="fm-stats" aria-label="Community statistics">
        <div class="fm-stat"><span class="fm-stat-ico"><?= icon('chat', 22) ?></span><div><b><?= $stats['posts'] ?></b><span>Total posts</span></div></div>
        <div class="fm-stat"><span class="fm-stat-ico"><?= icon('chat', 22) ?></span><div><b><?= $stats['comments'] ?></b><span>Total comments</span></div></div>
        <div class="fm-stat"><span class="fm-stat-ico"><?= icon('star', 22) ?></span><div><b><?= $stats['active'] ?></b><span>Active discussions</span></div></div>
        <div class="fm-stat"><span class="fm-stat-ico"><?= icon('users', 22) ?></span><div><b><?= $stats['members'] ?></b><span>Community members</span></div></div>
    </div>

    <?php $alertErrors = []; require __DIR__ . '/partials/alerts.php'; ?>
    <?= fm_notices($ban, $unreadWarnings) ?>
    <?php if (!$isLogged): ?>
        <div class="fm-notice fm-notice-info"><?= icon('user', 20) ?><div><b>Welcome!</b><p>You can read every discussion. <a href="index.php?action=login">Log in</a> or <a href="index.php?action=register">create an account</a> to publish, comment and react.</p></div></div>
    <?php endif; ?>

    <div class="fm-head">
        <div><span class="fm-eyebrow">Smart Living Community</span><h2><?= $mine ? 'My posts' : 'Explore discussions' ?></h2></div>
        <form class="fm-filters" method="GET" action="index.php" role="search">
            <input type="hidden" name="action" value="forum">
            <?php if ($mine): ?><input type="hidden" name="mine" value="1"><?php endif; ?>
            <input name="q" type="search" maxlength="100" placeholder="Search a discussion…" value="<?= e($q) ?>" aria-label="Search">
            <select name="topic" aria-label="Topic">
                <option value="">All topics</option>
                <?php foreach (PostController::TOPICS as $k => $l): ?><option value="<?= $k ?>" <?= $topic === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
            </select>
            <select name="sort" aria-label="Sort">
                <?php foreach (PostController::SORTS as $k => $l): ?><option value="<?= $k ?>" <?= $sort === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-primary btn-sm"><?= icon('search', 16) ?> Search</button>
        </form>
    </div>

    <nav class="fm-tabs" aria-label="Filter">
        <a class="fm-tab <?= !$mine && $topic === '' ? 'active' : '' ?>" href="index.php?action=forum">All</a>
        <?php foreach (PostController::TOPICS as $k => $l): ?>
            <a class="fm-tab <?= !$mine && $topic === $k ? 'active' : '' ?>" href="index.php?action=forum&amp;topic=<?= $k ?>"><?= e($l) ?></a>
        <?php endforeach; ?>
        <?php if ($isLogged): ?><a class="fm-tab <?= $mine ? 'active' : '' ?>" href="index.php?action=forum&amp;mine=1">My posts</a><?php endif; ?>
    </nav>
    <?php if ($q !== ''): ?><p class="fm-count"><?= count($posts) ?> result(s)</p><?php endif; ?>

    <?php if (empty($posts)): ?>
        <div class="fm-empty"><?= icon('chat', 34) ?><h3>No discussion found</h3><p>Try another search or start the first conversation.</p>
            <a href="index.php?action=post_create" class="btn btn-primary"><?= icon('plus', 16) ?> New post</a></div>
    <?php else: ?>
        <div class="fm-grid">
            <?php foreach ($posts as $p): $url = 'index.php?action=post&amp;id=' . $p->getId(); ?>
                <article class="fm-card">
                    <?php if ($p->getImagePath()): ?>
                        <a class="fm-card-img" href="<?= $url ?>"><img src="<?= e(ForumImage::url($p->getImagePath())) ?>" alt="Image of the post" loading="lazy"></a>
                    <?php endif; ?>
                    <div class="fm-card-body">
                        <div class="fm-meta"><span class="fm-dot"></span><span><?= e(PostController::TOPICS[$p->getTopic()] ?? '') ?></span></div>
                        <h3 dir="auto"><a href="<?= $url ?>"><?= e($p->getTitle()) ?></a></h3>
                        <p class="fm-excerpt" dir="auto"><?= e($p->getExcerpt(150)) ?></p>
                        <div class="fm-author">
                            <span class="fm-avatar"><?= e($p->getAuthorInitial()) ?></span>
                            <div><b><a href="index.php?action=forum_profile&amp;id=<?= $p->getUserId() ?>"><?= e($p->getAuthorName()) ?></a></b>
                                <span><?= e(date('d M Y', strtotime($p->getCreatedAt()))) ?></span></div>
                        </div>
                        <?= fm_reactions('post', $p->getId(), $p->getLikeCount(), $p->getDislikeCount(), $p->getUserReaction(), $csrfToken, $canReact) ?>
                        <div class="fm-card-foot">
                            <span><?= icon('chat', 15) ?> <?= $p->getCommentCount() ?> comment(s)</span>
                            <a class="fm-more" href="<?= $url ?>">Read more →</a>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div></section>
<?php
$content = ob_get_clean();
$title = 'Community forum';
$activePage = 'forum';
require __DIR__ . '/layout.php';
