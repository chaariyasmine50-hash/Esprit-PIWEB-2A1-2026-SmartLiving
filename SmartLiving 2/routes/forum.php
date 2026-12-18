<?php
/**
 * routes/forum.php - Module 3 Forum (Post 1-* Comment).
 * Included by index.php ("default:"). Returns true if it handled the action.
 */

require_once __DIR__ . '/../controllers/PostController.php';
require_once __DIR__ . '/../controllers/CommentController.php';

$postController    = new PostController($authController);
$commentController = new CommentController($authController);
$isAdminUser       = AuthController::isAuthenticated() && ($_SESSION['role'] ?? '') === 'admin';

switch ($action) {

    // ======================= FRONT OFFICE =======================
    case 'forum':
        AuthController::requireAuth();
        $q     = trim((string) ($_GET['q'] ?? ''));
        $topic = (string) ($_GET['topic'] ?? '');
        $mine  = isset($_GET['mine']);
        $posts = $postController->search($q, $topic, $mine ? (int) $_SESSION['user_id'] : 0);
        $flash = AuthController::takeFlash();
        require __DIR__ . '/../views/forum.php';
        return true;

    case 'post':
        AuthController::requireAuth();
        $post = $postController->findById((int) ($_GET['id'] ?? 0));
        if (!$post) {
            AuthController::flash('error', 'This post does not exist.');
            redirect('forum');
        }
        $comments  = $commentController->getByPost($post->getId());
        $errors    = [];
        $old       = [];
        $flash     = AuthController::takeFlash();
        $csrfToken = $authController->getCsrfToken();
        require __DIR__ . '/../views/post.php';
        return true;

    case 'post_create':
    case 'post_edit':
        AuthController::requireAuth();
        $editPost = null;
        if ($action === 'post_edit') {
            $editPost = $postController->findById((int) ($_GET['id'] ?? 0));
            if (!$editPost || $editPost->getUserId() !== (int) $_SESSION['user_id']) {
                AuthController::flash('error', 'You can only edit your own posts.');
                redirect('forum');
            }
        }
        $errors = [];
        $old = $editPost ? ['title' => $editPost->getTitle(), 'content' => $editPost->getContent(), 'topic' => $editPost->getTopic()] : ['topic' => ''];
        if ($isPost) {
            if ($editPost) {
                $errors = $postController->update($editPost->getId(), (int) $_SESSION['user_id'], $_POST);
                $targetId = $editPost->getId();
            } else {
                [$errors, $targetId] = $postController->create($_POST, (int) $_SESSION['user_id']);
            }
            if (empty($errors)) {
                AuthController::flash('success', $editPost ? 'Your post has been updated.' : 'Your post has been published. +' . PostController::POST_POINTS . ' green points!');
                redirect('post', '&id=' . $targetId);
            }
            $old = $_POST;
        }
        $csrfToken = $authController->getCsrfToken();
        require __DIR__ . '/../views/post_form.php';
        return true;

    case 'post_delete':
        AuthController::requireAuth();
        if ($isPost) {
            $errors = $postController->delete((int) ($_POST['id'] ?? 0), (int) $_SESSION['user_id'], $isAdminUser, $_POST);
            AuthController::flash(empty($errors) ? 'success' : 'error', empty($errors) ? 'The post and its comments have been deleted.' : $errors[0]);
        }
        redirect(($_POST['back'] ?? '') === 'admin' && $isAdminUser ? 'admin_forum' : 'forum');
        return true;

    case 'comment_add':
        AuthController::requireAuth();
        $postId = (int) ($_GET['id'] ?? 0);
        if (!$isPost) {
            redirect('post', '&id=' . $postId);
        }
        $errors = $commentController->add($postId, (int) $_SESSION['user_id'], $_POST);
        if (empty($errors)) {
            AuthController::flash('success', 'Your comment has been added.');
            redirect('post', '&id=' . $postId);
        }
        $post = $postController->findById($postId);
        if (!$post) {
            redirect('forum');
        }
        $comments  = $commentController->getByPost($postId);
        $old       = $_POST;
        $flash     = null;
        $csrfToken = $authController->getCsrfToken();
        require __DIR__ . '/../views/post.php';
        return true;

    case 'comment_delete':
        AuthController::requireAuth();
        $comment = $commentController->findById((int) ($_POST['id'] ?? 0));
        if ($isPost && $comment) {
            $errors = $commentController->delete($comment->getId(), (int) $_SESSION['user_id'], $isAdminUser, $_POST);
            AuthController::flash(empty($errors) ? 'success' : 'error', empty($errors) ? 'The comment has been deleted.' : $errors[0]);
            if (($_POST['back'] ?? '') === 'admin' && $isAdminUser) {
                redirect('admin_post', '&id=' . $comment->getPostId());
            }
            redirect('post', '&id=' . $comment->getPostId());
        }
        redirect('forum');
        return true;

    // ======================= BACK OFFICE =======================
    case 'admin_forum':
        AuthController::requireRole('admin');
        $user      = $authController->findById((int) $_SESSION['user_id']);
        $q         = trim((string) ($_GET['q'] ?? ''));
        $topic     = (string) ($_GET['topic'] ?? '');
        $posts     = $postController->search($q, $topic);
        $stats     = $postController->getStats();
        $flash     = AuthController::takeFlash();
        $csrfToken = $authController->getCsrfToken();
        require __DIR__ . '/../views/admin_forum.php';
        return true;

    case 'admin_post':
        AuthController::requireRole('admin');
        $user = $authController->findById((int) $_SESSION['user_id']);
        $post = $postController->findById((int) ($_GET['id'] ?? 0));
        if (!$post) {
            AuthController::flash('error', 'This post does not exist.');
            redirect('admin_forum');
        }
        $comments  = $commentController->getByPost($post->getId());
        $flash     = AuthController::takeFlash();
        $csrfToken = $authController->getCsrfToken();
        require __DIR__ . '/../views/admin_post.php';
        return true;
}

return false;
