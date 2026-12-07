<?php
require_once __DIR__ . '/../../controller/AuthController.php';
require_once __DIR__ . '/../../controller/forum/CommentController.php';
require_once __DIR__ . '/../../controller/forum/PostController.php';

$currentUser = AuthController::requireLogin();
$isAdmin     = AuthController::isAdmin();
$commentC    = new CommentController();
$postC       = new PostController();
$posts       = $postC->listPosts();

$id = isset($_GET['id']) ? (int)$_GET['id'] : (int)($_POST['id'] ?? 0);
$existing = $commentC->getCommentById($id);

if (!$existing || (!$isAdmin && (int)$existing['user_id'] !== (int)$currentUser['id'])) {
    AuthController::flash("Comment not found or access denied.", 'error');
    header("Location: listComments.php");
    exit;
}

// Contrôle de saisie PHP (Internal to updateComment.php)
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postId  = $isAdmin ? (int)($_POST['post_id'] ?? $existing['post_id']) : (int)$existing['post_id'];
    $content = trim($_POST['content'] ?? '');
    $isSol   = $isAdmin ? (isset($_POST['is_solution']) ? 1 : 0) : (int)$existing['is_solution'];

    $errors = [];
    if (!$postC->getPostById($postId)) {
        $errors[] = "Please select a valid Parent Post.";
    }
    if ($content === '' || mb_strlen($content) < 3 || !preg_match('/[\p{L}]{2,}/u', $content)) {
        $errors[] = "Comment Content cannot be empty and must contain letters (min 3 chars).";
    }

    if (empty($errors)) {
        $commentC->updateComment(new Comment($id, $postId, (int)$existing['user_id'], $content, $isSol), $id);
        AuthController::flash("Comment #$id updated.");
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
    <title>Update Comment #<?= $id ?> — EcoPulse Smart City</title>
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
                    <span>/</span> <a href="listComments.php">Comments</a> <span>/</span> <span>Edit #<?= $id ?></span>
                </div>
                <h1><i class="fa-solid fa-pen-to-square"></i> Edit Comment #<?= $id ?></h1>
                <p>Update your reply content or moderation solution badge.</p>
            </div>
            <a href="listComments.php" class="btn btn-outline" style="background:rgba(255,255,255,0.95);z-index:1;">
                <i class="fa-solid fa-arrow-left"></i> Back to Comments
            </a>
        </section>

        <div class="glass-card form-card-centered">
            <div class="card-header">
                <div class="card-title"><i class="fa-solid fa-pen"></i> Comment #<?= $id ?> Details</div>
            </div>
            <?php if ($error): ?>
                <div class="alert-box alert-error"><i class="fa-solid fa-triangle-exclamation"></i><span><?= htmlspecialchars($error) ?></span></div>
            <?php endif; ?>
            <form id="formUpdateComment" method="POST" novalidate>
                <input type="hidden" name="id" value="<?= $id ?>">
                <?php if ($isAdmin): ?>
                <div class="form-group">
                    <label>Parent Post</label>
                    <select name="post_id" class="form-control">
                        <?php foreach ($posts as $p): ?>
                            <option value="<?= (int)$p['id'] ?>" <?= (int)($_POST['post_id'] ?? $existing['post_id']) === (int)$p['id'] ? 'selected' : '' ?>><?= htmlspecialchars($p['title']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>
                <div class="form-group">
                    <label>Comment Content</label>
                    <textarea name="content" id="content" class="form-control" rows="4"><?= htmlspecialchars($_POST['content'] ?? $existing['content']) ?></textarea>
                    <div class="field-error-msg" id="err_content"></div>
                </div>
                <?php if ($isAdmin): ?>
                <div class="form-group" style="display:flex;align-items:center;gap:0.5rem;">
                    <input type="checkbox" name="is_solution" value="1" id="chkSolUpd" <?= (int)$existing['is_solution'] === 1 ? 'checked' : '' ?>>
                    <label for="chkSolUpd" style="margin:0;">Mark as Verified Green Solution</label>
                </div>
                <?php endif; ?>
                <div style="display:flex;gap:0.75rem;">
                    <button type="submit" class="btn btn-primary"><i class="fa-solid fa-check"></i> Update Comment</button>
                    <a href="listComments.php" class="btn btn-outline">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>
<script src="../assets/js/smartcity.js"></script>
<script>
document.getElementById('formUpdateComment').addEventListener('submit', function(e) {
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
