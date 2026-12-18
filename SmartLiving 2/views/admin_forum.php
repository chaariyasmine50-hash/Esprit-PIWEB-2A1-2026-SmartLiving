<?php
// Back office - forum moderation
require_once __DIR__ . '/partials/helpers.php';
ob_start();
?>
<link rel="stylesheet" href="views/assets/css/modules_admin.css">

<section class="ph"><div><p class="crumb">Admin / Forum</p><h1>Forum moderation</h1><p>Read the discussions and delete the posts or comments that break the rules.</p></div></section>

<?php $alertErrors = []; require __DIR__ . '/partials/alerts.php'; ?>

<section class="kpis kpis-3">
    <article class="kpi"><div class="i" style="background:#F3E8FF;color:#7C3AED"><?= icon('chat', 26) ?></div><div><b><?= $stats['posts'] ?></b><span>Posts</span></div></article>
    <article class="kpi"><div class="i" style="background:#E8EFFD;color:#2563EB"><?= icon('paperclip', 26) ?></div><div><b><?= $stats['comments'] ?></b><span>Comments</span></div></article>
    <article class="kpi"><div class="i" style="background:#E7F6EC;color:#16A34A"><?= icon('clock', 26) ?></div><div><b><?= $stats['week'] ?></b><span>Posts this week</span></div></article>
</section>

<section class="panel">
    <div class="hd">
        <div><h3>All posts</h3><p class="sub" style="margin:0"><?= count($posts) ?> result(s)</p></div>
        <form class="filters" method="GET" action="index.php" role="search">
            <input type="hidden" name="action" value="admin_forum">
            <input name="q" type="search" maxlength="100" placeholder="Title or message…" value="<?= e($q) ?>" aria-label="Search">
            <select name="topic" aria-label="Topic"><option value="">All topics</option><?php foreach (PostController::TOPICS as $k => $l): ?><option value="<?= $k ?>" <?= $topic === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select>
            <button class="btn btn-light" type="submit"><?= icon('filter', 16) ?> Apply</button>
        </form>
    </div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Post</th><th>Author</th><th>Topic</th><th>Comments</th><th>Date</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($posts as $p): ?>
                <tr>
                    <td><a href="index.php?action=admin_post&amp;id=<?= $p->getId() ?>"><b><?= e($p->getTitle()) ?></b></a><br><small class="muted"><?= e($p->getExcerpt(80)) ?></small></td>
                    <td><?= e($p->getAuthorName()) ?></td>
                    <td><?= e(PostController::TOPICS[$p->getTopic()] ?? '') ?></td>
                    <td class="center"><?= $p->getCommentCount() ?></td>
                    <td class="nowrap"><?= e(date('d M Y', strtotime($p->getCreatedAt()))) ?></td>
                    <td><div class="acts">
                        <a href="index.php?action=admin_post&amp;id=<?= $p->getId() ?>" class="icon-btn" title="Open"><?= icon('eye', 16) ?></a>
                        <form method="POST" action="index.php?action=post_delete" class="inline" data-confirm="Delete this post and its comments?">
                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>"><input type="hidden" name="id" value="<?= $p->getId() ?>"><input type="hidden" name="back" value="admin">
                            <button type="submit" class="icon-btn d" title="Delete"><?= icon('trash', 16) ?></button>
                        </form>
                    </div></td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($posts)): ?><tr><td colspan="6" class="empty">No post found.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php
$content = ob_get_clean();
$title = 'Forum';
$activePage = 'forum';
require __DIR__ . '/layout_admin.php';
