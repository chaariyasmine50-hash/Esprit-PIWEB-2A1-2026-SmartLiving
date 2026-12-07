<?php
require_once __DIR__ . '/../../controller/AuthController.php';
require_once __DIR__ . '/../../controller/forum/CommentController.php';
require_once __DIR__ . '/../../controller/forum/PostController.php';

$currentUser   = AuthController::requireLogin();
$isAdmin       = AuthController::isAdmin();
$postC         = new PostController();
$posts         = $postC->listPosts();
$preselectedId = (int)($_GET['post_id'] ?? $_POST['post_id'] ?? 0);

// Contrôle de saisie PHP (Internal to createComment.php)
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postId  = (int)($_POST['post_id'] ?? 0);
    $content = trim($_POST['content'] ?? '');
    $isSol   = $isAdmin && isset($_POST['is_solution']) ? 1 : 0;

    $errors = [];
    if (!$postC->getPostById($postId)) {
        $errors[] = "Please select a valid Parent Post.";
    }
    if ($content === '' || mb_strlen($content) < 3 || !preg_match('/[\p{L}]{2,}/u', $content)) {
        $errors[] = "Comment Content cannot be empty and must contain letters (min 3 chars).";
    }

    if (empty($errors)) {
        $commentC = new CommentController();
        $commentC->addComment(new Comment(null, $postId, (int)$currentUser['id'], $content, $isSol));
        AuthController::flash("Comment posted.");
        header("Location: listComments.php");
        exit;
    } else {
        $error = implode(' | ', $errors);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Comment — EcoPulse Smart City</title>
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
                    <span>/</span> <a href="listComments.php">Comments</a> <span>/</span> <span>Add</span>
                </div>
                <h1><i class="fa-solid fa-reply"></i> Add Forum Comment</h1>
                <p>Post your reply to an active community forum discussion.</p>
            </div>
            <a href="listComments.php" class="btn btn-outline" style="background:rgba(255,255,255,0.95);z-index:1;">
                <i class="fa-solid fa-arrow-left"></i> Back to Comments
            </a>
        </section>

        <div class="crud-subnav">
            <a href="listPosts.php" class="subnav-pill"><i class="fa-solid fa-newspaper"></i> Posts List</a>
            <a href="createPost.php" class="subnav-pill"><i class="fa-solid fa-pen-nib"></i> Create Post</a>
            <a href="listComments.php" class="subnav-pill"><i class="fa-solid fa-comments"></i> Comments List</a>
            <a href="createComment.php" class="subnav-pill active"><i class="fa-solid fa-reply"></i> Add Comment</a>
        </div>

        <div class="glass-card form-card-centered">
            <div class="card-header">
                <div class="card-title"><i class="fa-solid fa-comment-medical"></i> New Comment</div>
            </div>
            <?php if ($error): ?>
                <div class="alert-box alert-error"><i class="fa-solid fa-triangle-exclamation"></i><span><?= htmlspecialchars($error) ?></span></div>
            <?php endif; ?>
            <form id="formCreateComment" method="POST" novalidate>
                <div class="form-group">
                    <label>Discussion Post</label>
                    <select name="post_id" class="form-control">
                        <?php foreach ($posts as $p): ?>
                            <option value="<?= (int)$p['id'] ?>" <?= $preselectedId === (int)$p['id'] ? 'selected' : '' ?>>
                                #<?= (int)$p['id'] ?> — <?= htmlspecialchars($p['title']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Comment Content (min 3 chars with letters)</label>
                    <textarea name="content" id="content" class="form-control" rows="4"><?= htmlspecialchars($_POST['content'] ?? '') ?></textarea>
                    <div class="field-error-msg" id="err_content"></div>
                </div>
                <?php if ($isAdmin): ?>
                <div class="form-group" style="display:flex;align-items:center;gap:0.5rem;">
                    <input type="checkbox" name="is_solution" value="1" id="chkSol">
                    <label for="chkSol" style="margin:0;">Mark as Verified Green Solution</label>
                </div>
                <?php endif; ?>
                <div style="display:flex;gap:0.75rem;">
                    <button type="submit" class="btn btn-primary"><i class="fa-solid fa-paper-plane"></i> Post Comment</button>
                    <a href="listComments.php" class="btn btn-outline">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>
<script src="../assets/js/smartcity.js"></script>
<script>
document.getElementById('formCreateComment').addEventListener('submit', function(e) {
    let valid = true;
    const hasLetters = /[\p{L}]{2,}/u;
    const content = document.getElementById('content');
    document.getElementById('err_content').textContent = '';

    if (content.value.trim().length < 3 || !hasLetters.test(content.value.trim())) {
        document.getElementById('err_content').textContent = 'Comment cannot be empty and must contain letters (min 3 chars).';
        content.classList.add('is-invalid'); valid = false;
    } else { content.classList.remove('is-invalid'); }

    if (!valid) e.preventDefault();
});
</script>
</body>
</html>
