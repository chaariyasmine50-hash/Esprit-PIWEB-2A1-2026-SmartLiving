<?php
require_once __DIR__ . '/../../controller/AuthController.php';
require_once __DIR__ . '/../../controller/forum/PostController.php';

$currentUser = AuthController::requireLogin();
$isAdmin     = AuthController::isAdmin();
$postC       = new PostController();

$id = isset($_GET['id']) ? (int)$_GET['id'] : (int)($_POST['id'] ?? 0);
$existing = $postC->getPostById($id);

if (!$existing || (!$isAdmin && (int)$existing['user_id'] !== (int)$currentUser['id'])) {
    AuthController::flash("Post not found or access denied.", 'error');
    header("Location: listPosts.php");
    exit;
}

// Contrôle de saisie PHP (Internal to updatePost.php)
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title   = trim($_POST['title'] ?? '');
    $content = trim($_POST['content'] ?? '');
    $topic   = trim($_POST['topic'] ?? '');
    $tags    = trim($_POST['tags'] ?? '');
    $status  = $isAdmin ? ($_POST['status'] ?? $existing['status']) : $existing['status'];

    $errors = [];
    if ($title === '' || mb_strlen($title) < 5 || !preg_match('/[\p{L}]{2,}/u', $title)) {
        $errors[] = "Post Title must contain letters and be at least 5 characters.";
    }
    if ($topic === '' || mb_strlen($topic) < 3 || !preg_match('/^[\p{L}\s\-\'\&]+$/u', $topic)) {
        $errors[] = "Topic must contain letters only (min 3 characters).";
    }
    if ($content === '' || mb_strlen($content) < 10 || !preg_match('/[\p{L}]{3,}/u', $content)) {
        $errors[] = "Post Content must be at least 10 characters with letters.";
    }

    if (empty($errors)) {
        $postC->updatePost(new Post($id, $title, $content, $topic, $tags, (int)$existing['likes_count'], (int)$existing['views_count'], $status, (int)$existing['user_id']), $id);
        AuthController::flash("Post #$id updated.");
        header("Location: listPosts.php");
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
    <title>Update Post #<?= $id ?> — EcoPulse Smart City</title>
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
                    <span>/</span> <a href="listPosts.php">Posts</a> <span>/</span> <span>Edit #<?= $id ?></span>
                </div>
                <h1><i class="fa-solid fa-pen-to-square"></i> Edit Forum Post #<?= $id ?></h1>
                <p>Update discussion title, topic, tags, or content.</p>
            </div>
            <a href="listPosts.php" class="btn btn-outline" style="background:rgba(255,255,255,0.95);z-index:1;">
                <i class="fa-solid fa-arrow-left"></i> Back to Posts
            </a>
        </section>

        <div class="glass-card form-card-centered">
            <div class="card-header">
                <div class="card-title"><i class="fa-solid fa-pen"></i> Post #<?= $id ?> Details</div>
            </div>
            <?php if ($error): ?>
                <div class="alert-box alert-error"><i class="fa-solid fa-triangle-exclamation"></i><span><?= htmlspecialchars($error) ?></span></div>
            <?php endif; ?>
            <form id="formUpdatePost" method="POST" novalidate>
                <input type="hidden" name="id" value="<?= $id ?>">
                <div class="form-group">
                    <label>Title</label>
                    <input type="text" name="title" id="title" class="form-control" value="<?= htmlspecialchars($_POST['title'] ?? $existing['title']) ?>">
                    <div class="field-error-msg" id="err_title"></div>
                </div>
                <div class="form-grid">
                    <div class="form-group">
                        <label>Topic (Letters only)</label>
                        <input type="text" name="topic" id="topic" class="form-control" value="<?= htmlspecialchars($_POST['topic'] ?? $existing['topic']) ?>">
                        <div class="field-error-msg" id="err_topic"></div>
                    </div>
                    <?php if ($isAdmin): ?>
                    <div class="form-group">
                        <label>Status</label>
                        <select name="status" class="form-control">
                            <?php foreach (['Published', 'Pinned', 'Archived'] as $s): ?>
                                <option value="<?= $s ?>" <?= ($_POST['status'] ?? $existing['status']) === $s ? 'selected' : '' ?>><?= $s ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php endif; ?>
                </div>
                <div class="form-group">
                    <label>Tags</label>
                    <input type="text" name="tags" class="form-control" value="<?= htmlspecialchars($_POST['tags'] ?? $existing['tags']) ?>">
                </div>
                <div class="form-group">
                    <label>Content</label>
                    <textarea name="content" id="content" class="form-control" rows="4"><?= htmlspecialchars($_POST['content'] ?? $existing['content']) ?></textarea>
                    <div class="field-error-msg" id="err_content"></div>
                </div>
                <div style="display:flex;gap:0.75rem;">
                    <button type="submit" class="btn btn-primary"><i class="fa-solid fa-check"></i> Update Post</button>
                    <a href="listPosts.php" class="btn btn-outline">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>
<script src="../assets/js/smartcity.js"></script>
<script>
document.getElementById('formUpdatePost').addEventListener('submit', function(e) {
    let valid = true;
    const hasLetters = /[\p{L}]{2,}/u;
    const alphaOnly = /^[\p{L}\s\-\'\&]+$/u;
    const title = document.getElementById('title');
    const topic = document.getElementById('topic');
    const content = document.getElementById('content');
    document.querySelectorAll('.field-error-msg').forEach(el => el.textContent = '');

    if (title.value.trim().length < 5 || !hasLetters.test(title.value.trim())) {
        document.getElementById('err_title').textContent = 'Post Title must contain letters and be at least 5 characters.';
        title.classList.add('is-invalid'); valid = false;
    } else { title.classList.remove('is-invalid'); }

    if (topic.value.trim().length < 3 || !alphaOnly.test(topic.value.trim())) {
        document.getElementById('err_topic').textContent = 'Topic must contain letters only (min 3 characters).';
        topic.classList.add('is-invalid'); valid = false;
    } else { topic.classList.remove('is-invalid'); }

    if (content.value.trim().length < 10 || !hasLetters.test(content.value.trim())) {
        document.getElementById('err_content').textContent = 'Content must be at least 10 characters with letters.';
        content.classList.add('is-invalid'); valid = false;
    } else { content.classList.remove('is-invalid'); }

    if (!valid) e.preventDefault();
});
</script>
</body>
</html>
