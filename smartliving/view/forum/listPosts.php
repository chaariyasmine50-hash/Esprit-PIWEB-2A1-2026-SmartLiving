<?php
require_once __DIR__ . '/../../controller/AuthController.php';
require_once __DIR__ . '/../../controller/forum/PostController.php';

$currentUser = AuthController::requireLogin();
$isAdmin     = AuthController::isAdmin();
$postC       = new PostController();

// Handle inline upvote POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'like') {
    $pid = (int)($_POST['id'] ?? 0);
    $liked = $_SESSION['liked_posts'] ?? [];
    if ($pid > 0 && !in_array($pid, $liked, true)) {
        $postC->likePost($pid);
        $_SESSION['liked_posts'][] = $pid;
        AuthController::flash("Upvoted forum proposal!");
    } else {
        AuthController::flash("You already upvoted this proposal in this session.", 'error');
    }
    header("Location: listPosts.php");
    exit;
}

$posts = $postC->listPosts();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forum Posts — List (EcoPulse Smart City)</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/smartcity.css">
</head>
<body>
<div class="app-wrapper">
    <?php
    $basePrefix = '../../';
    $activeNav  = 'forum';
    include __DIR__ . '/../partials/navbar.php';
    ?>

    <div class="container">
        <section class="crud-page-header">
            <div>
                <div class="breadcrumb-trail">
                    <a href="../../index.php?page=<?= $isAdmin ? 'admin' : 'user' ?>"><?= $isAdmin ? 'Admin Dashboard' : 'Citizen Hub' ?></a>
                    <span>/</span> <span>Community Forum</span> <span>/</span> <span>Posts</span>
                </div>
                <h1><i class="fa-solid fa-newspaper"></i> Community Forum Posts</h1>
                <p>Explore, publish, and upvote Smart City proposals shared by citizens.</p>
            </div>
            <a href="createPost.php" class="btn btn-green" style="z-index:1;">
                <i class="fa-solid fa-plus"></i> New Forum Post
            </a>
        </section>

        <div class="crud-subnav">
            <a href="listPosts.php" class="subnav-pill active"><i class="fa-solid fa-newspaper"></i> Posts List</a>
            <a href="createPost.php" class="subnav-pill"><i class="fa-solid fa-pen-nib"></i> Create Post</a>
            <a href="listComments.php" class="subnav-pill"><i class="fa-solid fa-comments"></i> Comments List</a>
            <a href="createComment.php" class="subnav-pill"><i class="fa-solid fa-reply"></i> Add Comment</a>
        </div>

        <div class="full-card">
            <div class="card-header">
                <div class="card-title"><i class="fa-solid fa-list-check"></i> All Forum Posts (<?= count($posts) ?>)</div>
                <div class="search-input-wrap">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="text" class="form-control" placeholder="Search posts or topics..." data-search-target=".post-row">
                </div>
            </div>
            <div class="table-responsive">
                <table class="smart-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Title & Content</th>
                            <th>Topic</th>
                            <th>Author</th>
                            <th>Engagement</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($posts as $p):
                            $canEdit = $isAdmin || ((int)$p['user_id'] === (int)$currentUser['id']);
                        ?>
                        <tr class="post-row">
                            <td><strong>#<?= (int)$p['id'] ?></strong></td>
                            <td>
                                <strong><?= htmlspecialchars($p['title']) ?></strong>
                                <div style="font-size:0.78rem;color:var(--slate-500);"><?= htmlspecialchars($p['content']) ?></div>
                            </td>
                            <td><span class="badge badge-blue"><?= htmlspecialchars($p['topic']) ?></span></td>
                            <td><?= htmlspecialchars($p['author_name'] ?? 'Citizen') ?></td>
                            <td>
                                <div style="display:flex;gap:0.35rem;align-items:center;">
                                    <form method="POST" style="display:inline;">
                                        <input type="hidden" name="action" value="like">
                                        <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                                        <button type="submit" class="btn btn-outline btn-sm" title="Upvote">
                                            <i class="fa-solid fa-thumbs-up" style="color:var(--green-600);"></i> <?= (int)$p['likes_count'] ?>
                                        </button>
                                    </form>
                                    <a href="createComment.php?post_id=<?= (int)$p['id'] ?>" class="badge badge-green" style="text-decoration:none;">
                                        <i class="fa-solid fa-comment"></i> <?= (int)$p['comments_count'] ?>
                                    </a>
                                </div>
                            </td>
                            <td><span class="badge badge-<?= htmlspecialchars($p['status']) ?>"><?= htmlspecialchars($p['status']) ?></span></td>
                            <td>
                                <div style="display:flex;gap:0.4rem;">
                                    <a href="createComment.php?post_id=<?= (int)$p['id'] ?>" class="btn btn-green btn-sm" title="Reply"><i class="fa-solid fa-reply"></i></a>
                                    <?php if ($canEdit): ?>
                                        <a href="updatePost.php?id=<?= (int)$p['id'] ?>" class="btn btn-outline btn-sm"><i class="fa-solid fa-pen"></i> Edit</a>
                                        <a href="deletePost.php?id=<?= (int)$p['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete this post and its comments?');"><i class="fa-solid fa-trash"></i></a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<script src="../assets/js/smartcity.js"></script>
</body>
</html>
