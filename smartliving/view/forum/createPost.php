<?php
require_once __DIR__ . '/../../controller/AuthController.php';
require_once __DIR__ . '/../../controller/forum/PostController.php';

$currentUser = AuthController::requireLogin();
$isAdmin     = AuthController::isAdmin();

// Contrôle de saisie PHP (Internal to createPost.php)
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title   = trim($_POST['title'] ?? '');
    $content = trim($_POST['content'] ?? '');
    $topic   = trim($_POST['topic'] ?? '');
    $tags    = trim($_POST['tags'] ?? '');
    $status  = $isAdmin ? ($_POST['status'] ?? 'Published') : 'Published';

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
        $postC = new PostController();
        $postC->addPost(new Post(null, $title, $content, $topic, $tags, 0, 0, $status, (int)$currentUser['id']));
        AuthController::flash("Forum post published.");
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
    <title>Create Forum Post — EcoPulse Smart City</title>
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
                    <span>/</span> <a href="listPosts.php">Posts</a> <span>/</span> <span>Create</span>
                </div>
                <h1><i class="fa-solid fa-pen-nib"></i> Publish New Forum Post</h1>
                <p>Start a Smart City innovation topic or citizen proposal.</p>
            </div>
            <a href="listPosts.php" class="btn btn-outline" style="background:rgba(255,255,255,0.95);z-index:1;">
                <i class="fa-solid fa-arrow-left"></i> Back to Posts
            </a>
        </section>

        <div class="crud-subnav">
            <a href="listPosts.php" class="subnav-pill"><i class="fa-solid fa-newspaper"></i> Posts List</a>
            <a href="createPost.php" class="subnav-pill active"><i class="fa-solid fa-pen-nib"></i> Create Post</a>
            <a href="listComments.php" class="subnav-pill"><i class="fa-solid fa-comments"></i> Comments List</a>
            <a href="createComment.php" class="subnav-pill"><i class="fa-solid fa-reply"></i> Add Comment</a>
        </div>

        <div class="glass-card form-card-centered">
            <div class="card-header">
                <div class="card-title"><i class="fa-solid fa-newspaper"></i> Forum Post Details</div>
            </div>
            <?php if ($error): ?>
                <div class="alert-box alert-error"><i class="fa-solid fa-triangle-exclamation"></i><span><?= htmlspecialchars($error) ?></span></div>
            <?php endif; ?>
            <form id="formCreatePost" method="POST" novalidate>
                <div class="form-group">
                    <label>Title (min 5 chars with letters)</label>
                    <input type="text" name="title" id="title" class="form-control" value="<?= htmlspecialchars($_POST['title'] ?? '') ?>">
                    <div class="field-error-msg" id="err_title"></div>
                </div>
                <div class="form-grid">
                    <div class="form-group">
                        <label>Topic</label>
                        <select name="topic" class="form-control">
                            <?php foreach (['Smart Mobility', 'Renewable Energy', 'Urban Agriculture', 'IoT & Open Data', 'Zero-Waste City'] as $t): ?>
                                <option value="<?= $t ?>" <?= ($_POST['topic'] ?? '') === $t ? 'selected' : '' ?>><?= $t ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php if ($isAdmin): ?>
                    <div class="form-group">
                        <label>Status</label>
                        <select name="status" class="form-control">
                            <option value="Published">Published</option>
                            <option value="Pinned">Pinned</option>
                            <option value="Archived">Archived</option>
                        </select>
                    </div>
                    <?php endif; ?>
                </div>
                <div class="form-group">
                    <label>Tags (comma-separated)</label>
                    <input type="text" name="tags" class="form-control" value="<?= htmlspecialchars($_POST['tags'] ?? 'SmartCity,Eco') ?>">
                </div>
                <div class="form-group">
                    <label>Content (min 10 chars)</label>
                    <textarea name="content" id="content" class="form-control" rows="4"><?= htmlspecialchars($_POST['content'] ?? '') ?></textarea>
                    <div class="field-error-msg" id="err_content"></div>
                </div>
                <div style="display:flex;gap:0.75rem;">
                    <button type="submit" class="btn btn-primary"><i class="fa-solid fa-paper-plane"></i> Publish Post</button>
                    <a href="listPosts.php" class="btn btn-outline">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>
<script src="../assets/js/smartcity.js"></script>
<script>
document.getElementById('formCreatePost').addEventListener('submit', function(e) {
    let valid = true;
    const hasLetters = /[\p{L}]{2,}/u;
    const title = document.getElementById('title');
    const content = document.getElementById('content');
    document.querySelectorAll('.field-error-msg').forEach(el => el.textContent = '');

    if (title.value.trim().length < 5 || !hasLetters.test(title.value.trim())) {
        document.getElementById('err_title').textContent = 'Post Title must contain letters and be at least 5 characters.';
        title.classList.add('is-invalid'); valid = false;
    } else { title.classList.remove('is-invalid'); }

    if (content.value.trim().length < 10 || !hasLetters.test(content.value.trim())) {
        document.getElementById('err_content').textContent = 'Content must be at least 10 characters with letters.';
        content.classList.add('is-invalid'); valid = false;
    } else { content.classList.remove('is-invalid'); }

    if (!valid) e.preventDefault();
});
</script>
</body>
</html>
