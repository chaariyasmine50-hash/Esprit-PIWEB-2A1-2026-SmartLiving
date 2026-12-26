<?php
// Front office - public profile of a forum author with his published posts
// Expects: $author (array), $posts (PostModel[]), $csrfToken, $ban, $unreadWarnings
require_once __DIR__ . '/partials/helpers.php';
require_once __DIR__ . '/partials/forum_ui.php';
$canReact = !empty($_SESSION['user_id']) && empty($ban);
$name = trim($author['first_name'] . ' ' . $author['last_name']);
ob_start();
?>
<link rel="stylesheet" href="views/assets/css/modules.css">
<link rel="stylesheet" href="views/assets/css/forum.css">
<script src="views/assets/js/forum.js" defer></script>

<section class="page-head"><div class="container">
    <p class="crumbs"><a href="index.php?action=forum">Forum</a> / Member</p>
    <h1>Member profile</h1>
</div></section>

<section class="block fm fm-page-pad"><div class="container">
    <?php $alertErrors = []; require __DIR__ . '/partials/alerts.php'; ?>
    <div class="fm-profile">
        <span class="fm-avatar fm-avatar-lg"><?= e(mb_strtoupper(mb_substr($name !== '' ? $name : '?', 0, 1))) ?></span>
        <div>
            <h2><?= e($name) ?></h2>
            <p class="muted">@<?= e($author['username']) ?> · <?= $author['role'] === 'admin' ? 'Municipality' : 'Citizen' ?> · Member since <?= e(date('M Y', strtotime($author['created_at']))) ?></p>
        </div>
        <div class="fm-profile-stats">
            <div><b><?= (int) $author['post_count'] ?></b><span>Posts</span></div>
            <div><b><?= (int) $author['comment_count'] ?></b><span>Comments</span></div>
            <div><b><?= (int) $author['likes_received'] ?></b><span>Likes received</span></div>
            <?php if ($author['role'] !== 'admin'): ?><div><b><?= (int) $author['points'] ?></b><span>Green points</span></div><?php endif; ?>
        </div>
    </div>

    <div class="fm-head"><div><span class="fm-eyebrow">Smart Living Community</span><h2>Published posts</h2></div></div>
    <?php if (empty($posts)): ?>
        <div class="fm-empty"><h3>No post yet</h3><p>This member has not published any discussion yet.</p></div>
    <?php else: ?>
        <div class="fm-grid">
            <?php foreach ($posts as $p): $url = 'index.php?action=post&amp;id=' . $p->getId(); ?>
                <article class="fm-card">
                    <?php if ($p->getImagePath()): ?><a class="fm-card-img" href="<?= $url ?>"><img src="<?= e(ForumImage::url($p->getImagePath())) ?>" alt="Image of the post" loading="lazy"></a><?php endif; ?>
                    <div class="fm-card-body">
                        <div class="fm-meta"><span class="fm-dot"></span><span><?= e(PostController::TOPICS[$p->getTopic()] ?? '') ?></span></div>
                        <h3 dir="auto"><a href="<?= $url ?>"><?= e($p->getTitle()) ?></a></h3>
                        <p class="fm-excerpt" dir="auto"><?= e($p->getExcerpt(150)) ?></p>
                        <?= fm_reactions('post', $p->getId(), $p->getLikeCount(), $p->getDislikeCount(), $p->getUserReaction(), $csrfToken, $canReact) ?>
                        <div class="fm-card-foot">
                            <span><?= icon('chat', 15) ?> <?= $p->getCommentCount() ?> comment(s) · <?= e(date('d M Y', strtotime($p->getCreatedAt()))) ?></span>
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
$title = $name . ' - Forum';
$titleIsUserContent = true;
$activePage = 'forum';
require __DIR__ . '/layout.php';
