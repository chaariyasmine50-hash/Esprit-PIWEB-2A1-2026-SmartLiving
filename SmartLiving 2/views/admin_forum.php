<?php
// Back office - community forum: statistics, posts, comments, members (warnings / bans), warning history
// Expects: $tab, $stats, $posts, $comments, $members, $warnings, $q, $topic, $status, $banDurations, $csrfToken
require_once __DIR__ . '/partials/helpers.php';
ob_start();
$tabs = ['posts' => ['Posts', 'chat'], 'comments' => ['Comments', 'paperclip'], 'members' => ['Members', 'users'], 'warnings' => ['Warning history', 'alert']];
$back = 'admin_forum:' . $tab;
$statusBadge = static fn(string $s): string => '<span class="fa-status fa-' . $s . '">' . ($s === 'hidden' ? 'Hidden' : 'Published') . '</span>';
?>
<link rel="stylesheet" href="views/assets/css/modules_admin.css">
<link rel="stylesheet" href="views/assets/css/forum_admin.css">

<section class="ph"><div><p class="crumb">Admin / Forum</p><h1>Forum moderation</h1>
    <p>Manage the discussions and the comments, hide or publish them, and warn or ban the members who break the rules.</p></div>
    <div class="fa-ph-actions">
        <a href="index.php?action=admin_forum_post_create" class="btn btn-primary"><?= icon('plus', 16) ?> New post</a>
        <a href="index.php?action=admin_forum_comment_create" class="btn btn-light"><?= icon('plus', 16) ?> New comment</a>
    </div>
</section>

<?php $alertErrors = []; require __DIR__ . '/partials/alerts.php'; ?>

<section class="kpis fa-kpis">
    <article class="kpi"><div class="i" style="background:#F3E8FF;color:#7C3AED"><?= icon('chat', 24) ?></div><div><b><?= $stats['posts'] ?></b><span>Posts</span><small class="muted"><?= $stats['hidden_posts'] ?> hidden</small></div></article>
    <article class="kpi"><div class="i" style="background:#E8EFFD;color:#2563EB"><?= icon('paperclip', 24) ?></div><div><b><?= $stats['comments'] ?></b><span>Comments</span><small class="muted"><?= $stats['hidden_comments'] ?> hidden</small></div></article>
    <article class="kpi"><div class="i" style="background:#E7F6EC;color:#16A34A"><?= icon('heart', 24) ?></div><div><b><?= $stats['reactions'] ?></b><span>Reactions</span><small class="muted">👍 <?= $stats['likes'] ?> · 👎 <?= $stats['dislikes'] ?></small></div></article>
    <article class="kpi"><div class="i" style="background:#E0F2FE;color:#0369A1"><?= icon('users', 24) ?></div><div><b><?= $stats['active_users'] ?></b><span>Active users</span><small class="muted">last 30 days</small></div></article>
    <article class="kpi"><div class="i" style="background:#FEE2E2;color:#B91C1C"><?= icon('ban', 24) ?></div><div><b><?= $stats['banned_users'] ?></b><span>Banned users</span><small class="muted"><?= $stats['warnings'] ?> warnings sent</small></div></article>
</section>

<nav class="fa-tabs" aria-label="Forum sections">
    <?php foreach ($tabs as $k => [$label, $ico]): ?>
        <a href="index.php?action=admin_forum&amp;tab=<?= $k ?>" class="<?= $tab === $k ? 'active' : '' ?>"><?= icon($ico, 16) ?> <?= e($label) ?></a>
    <?php endforeach; ?>
</nav>

<section class="panel">
<?php if ($tab === 'posts'): ?>
    <div class="hd">
        <div><h3>All posts</h3><p class="sub" style="margin:0"><?= count($posts) ?> result(s)</p></div>
        <form class="filters" method="GET" action="index.php" role="search">
            <input type="hidden" name="action" value="admin_forum"><input type="hidden" name="tab" value="posts">
            <input name="q" type="search" maxlength="100" placeholder="Title, message or author…" value="<?= e($q) ?>" aria-label="Search">
            <select name="topic" aria-label="Topic"><option value="">All topics</option><?php foreach (PostController::TOPICS as $k => $l): ?><option value="<?= $k ?>" <?= $topic === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select>
            <select name="status" aria-label="Status"><option value="">All statuses</option><?php foreach (PostController::STATUSES as $k => $l): ?><option value="<?= $k ?>" <?= $status === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select>
            <button class="btn btn-light" type="submit"><?= icon('filter', 16) ?> Apply</button>
        </form>
    </div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Post</th><th>Author</th><th>Topic</th><th>Status</th><th>👍 / 👎</th><th>Comments</th><th>Date</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($posts as $p): ?>
                <tr class="<?= $p->isHidden() ? 'fa-row-hidden' : '' ?>">
                    <td><a href="index.php?action=admin_post&amp;id=<?= $p->getId() ?>"><b><?= e($p->getTitle()) ?></b></a><?= $p->getImagePath() ? ' ' . icon('camera', 14) : '' ?><br><small class="muted"><?= e($p->getExcerpt(70)) ?></small></td>
                    <td><?= e($p->getAuthorName()) ?></td>
                    <td><?= e(PostController::TOPICS[$p->getTopic()] ?? '') ?></td>
                    <td><?= $statusBadge($p->getStatus()) ?></td>
                    <td class="nowrap"><?= $p->getLikeCount() ?> / <?= $p->getDislikeCount() ?></td>
                    <td class="center"><?= $p->getCommentCount() ?></td>
                    <td class="nowrap"><?= e(date('d M Y', strtotime($p->getCreatedAt()))) ?></td>
                    <td><div class="acts">
                        <a href="index.php?action=admin_post&amp;id=<?= $p->getId() ?>" class="icon-btn" title="Open"><?= icon('eye', 16) ?></a>
                        <a href="index.php?action=admin_forum_post_edit&amp;id=<?= $p->getId() ?>" class="icon-btn" title="Edit"><?= icon('edit', 16) ?></a>
                        <form method="POST" action="index.php?action=admin_post_status" class="inline">
                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>"><input type="hidden" name="id" value="<?= $p->getId() ?>"><input type="hidden" name="back" value="<?= $back ?>">
                            <input type="hidden" name="status" value="<?= $p->isHidden() ? 'published' : 'hidden' ?>">
                            <button type="submit" class="icon-btn" title="<?= $p->isHidden() ? 'Publish' : 'Hide' ?>"><?= icon($p->isHidden() ? 'unlock' : 'lock', 16) ?></button>
                        </form>
                        <form method="POST" action="index.php?action=post_delete" class="inline" data-confirm="Delete this post and its comments?">
                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>"><input type="hidden" name="id" value="<?= $p->getId() ?>"><input type="hidden" name="back" value="admin">
                            <button type="submit" class="icon-btn d" title="Delete"><?= icon('trash', 16) ?></button>
                        </form>
                    </div></td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($posts)): ?><tr><td colspan="8" class="empty">No post found.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>

<?php elseif ($tab === 'comments'): ?>
    <div class="hd">
        <div><h3>All comments</h3><p class="sub" style="margin:0"><?= count($comments) ?> result(s)</p></div>
        <form class="filters" method="GET" action="index.php" role="search">
            <input type="hidden" name="action" value="admin_forum"><input type="hidden" name="tab" value="comments">
            <input name="q" type="search" maxlength="100" placeholder="Comment, post or author…" value="<?= e($q) ?>" aria-label="Search">
            <select name="status" aria-label="Status"><option value="">All statuses</option><?php foreach (CommentController::STATUSES as $k => $l): ?><option value="<?= $k ?>" <?= $status === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select>
            <button class="btn btn-light" type="submit"><?= icon('filter', 16) ?> Apply</button>
        </form>
    </div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Comment</th><th>Post</th><th>Author</th><th>Status</th><th>👍 / 👎</th><th>Date</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($comments as $c): ?>
                <tr class="<?= $c->isHidden() ? 'fa-row-hidden' : '' ?>">
                    <td><?= e(mb_strimwidth($c->getContent(), 0, 90, '…')) ?><?= $c->getImagePath() ? ' ' . icon('camera', 14) : '' ?></td>
                    <td><a href="index.php?action=admin_post&amp;id=<?= $c->getPostId() ?>"><?= e($c->getPostTitle()) ?></a></td>
                    <td><?= e($c->getAuthorName()) ?></td>
                    <td><?= $statusBadge($c->getStatus()) ?></td>
                    <td class="nowrap"><?= $c->getLikeCount() ?> / <?= $c->getDislikeCount() ?></td>
                    <td class="nowrap"><?= e(date('d M Y', strtotime($c->getCreatedAt()))) ?></td>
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
            <?php if (empty($comments)): ?><tr><td colspan="7" class="empty">No comment found.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>

<?php elseif ($tab === 'members'): ?>
    <div class="hd">
        <div><h3>Members</h3><p class="sub" style="margin:0">Warn a member, or ban him from the forum for a while or for good.</p></div>
        <form class="filters" method="GET" action="index.php" role="search">
            <input type="hidden" name="action" value="admin_forum"><input type="hidden" name="tab" value="members">
            <input name="q" type="search" maxlength="100" placeholder="Name, username or email…" value="<?= e($q) ?>" aria-label="Search">
            <button class="btn btn-light" type="submit"><?= icon('search', 16) ?> Search</button>
        </form>
    </div>
    <div class="fa-members">
        <?php foreach ($members as $m): $banned = (bool) $m['is_banned']; ?>
            <article class="fa-member<?= $banned ? ' is-banned' : '' ?>">
                <div class="fa-member-hd">
                    <span class="fa-avatar"><?= e(mb_strtoupper(mb_substr($m['first_name'], 0, 1))) ?></span>
                    <div>
                        <b><?= e($m['first_name'] . ' ' . $m['last_name']) ?></b>
                        <small class="muted">@<?= e($m['username']) ?> · <?= e($m['email']) ?></small>
                    </div>
                    <?php if ($banned): ?><span class="fa-status fa-banned"><?= $m['forum_banned_until'] ? 'Banned until ' . e(date('d M Y', strtotime($m['forum_banned_until']))) : 'Permanent ban' ?></span><?php endif; ?>
                </div>
                <p class="fa-member-stats"><?= (int) $m['post_count'] ?> post(s) · <?= (int) $m['comment_count'] ?> comment(s) · <?= (int) $m['warning_count'] ?> warning(s)</p>
                <?php if ($banned): ?>
                    <p class="fa-ban-reason"><b>Reason:</b> <?= e((string) $m['forum_ban_reason']) ?></p>
                <?php endif; ?>
                <div class="fa-member-actions">
                    <details>
                        <summary class="btn btn-light btn-sm"><?= icon('alert', 14) ?> Warn</summary>
                        <form method="POST" action="index.php?action=admin_forum_warn" novalidate data-validate>
                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>"><input type="hidden" name="user_id" value="<?= (int) $m['id'] ?>"><input type="hidden" name="back" value="<?= $back ?>">
                            <div class="field"><label for="warn-<?= (int) $m['id'] ?>">Reason of the warning *</label>
                                <textarea id="warn-<?= (int) $m['id'] ?>" name="reason" rows="3" maxlength="1000" data-rules="required|min:5|max:1000"></textarea><small class="err"></small></div>
                            <button type="submit" class="btn btn-primary btn-sm">Send the warning</button>
                        </form>
                    </details>
                    <?php if ($banned): ?>
                        <form method="POST" action="index.php?action=admin_forum_unban" class="inline" data-confirm="Lift the ban of this member?">
                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>"><input type="hidden" name="user_id" value="<?= (int) $m['id'] ?>"><input type="hidden" name="back" value="<?= $back ?>">
                            <button type="submit" class="btn btn-light btn-sm"><?= icon('unlock', 14) ?> Unban</button>
                        </form>
                    <?php else: ?>
                        <details>
                            <summary class="btn btn-light btn-sm fa-danger"><?= icon('ban', 14) ?> Ban</summary>
                            <form method="POST" action="index.php?action=admin_forum_ban" novalidate data-validate>
                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>"><input type="hidden" name="user_id" value="<?= (int) $m['id'] ?>"><input type="hidden" name="back" value="<?= $back ?>">
                                <div class="field"><label for="dur-<?= (int) $m['id'] ?>">Duration *</label>
                                    <select id="dur-<?= (int) $m['id'] ?>" name="duration" data-rules="required"><option value="">Choose…</option>
                                        <?php foreach ($banDurations as $k => $l): ?><option value="<?= $k ?>"><?= e($l) ?></option><?php endforeach; ?></select><small class="err"></small></div>
                                <div class="field"><label for="ban-<?= (int) $m['id'] ?>">Reason of the ban *</label>
                                    <textarea id="ban-<?= (int) $m['id'] ?>" name="reason" rows="3" maxlength="1000" data-rules="required|min:5|max:1000"></textarea><small class="err"></small></div>
                                <button type="submit" class="btn btn-danger btn-sm">Ban from the forum</button>
                            </form>
                        </details>
                    <?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>
        <?php if (empty($members)): ?><p class="empty">No member found.</p><?php endif; ?>
    </div>

<?php else: ?>
    <div class="hd"><div><h3>Warning history</h3><p class="sub" style="margin:0">The last warnings and bans sent to the members.</p></div></div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Member</th><th>Reason</th><th>By</th><th>Date</th><th>Read</th></tr></thead>
            <tbody>
            <?php foreach ($warnings as $w): ?>
                <tr>
                    <td class="nowrap"><b><?= e($w->getUserName()) ?></b></td>
                    <td><?= e($w->getReason()) ?></td>
                    <td class="nowrap"><?= e($w->getAdminName() !== '' ? $w->getAdminName() : '—') ?></td>
                    <td class="nowrap"><?= e(date('d M Y · H:i', strtotime($w->getCreatedAt()))) ?></td>
                    <td><?= $w->isRead() ? '<span class="fa-status fa-published">Read</span>' : '<span class="fa-status fa-hidden">Not read</span>' ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($warnings)): ?><tr><td colspan="5" class="empty">No warning sent yet.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
</section>
<?php
$content = ob_get_clean();
$title = 'Forum moderation';
$activePage = 'forum';
require __DIR__ . '/layout_admin.php';
