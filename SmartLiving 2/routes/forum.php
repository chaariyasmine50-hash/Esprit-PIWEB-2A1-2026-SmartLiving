<?php
/**
 * routes/forum.php - Module Community Forum (Saied): Post 1-* Comment, reactions, moderation.
 * Included by index.php ("default:"). Returns true if it handled the action.
 *
 * Visitors can browse the discussions, the posts and the author profiles.
 * Publishing, commenting, reacting and the warnings need an account.
 */

require_once __DIR__ . '/../controllers/PostController.php';
require_once __DIR__ . '/../controllers/CommentController.php';
require_once __DIR__ . '/../controllers/ForumModerationController.php';

$postController       = new PostController($authController);
$commentController    = new CommentController($authController);
$moderationController = new ForumModerationController($authController);
$viewerId             = AuthController::isAuthenticated() ? (int) $_SESSION['user_id'] : 0;
$isAdminUser          = $viewerId > 0 && ($_SESSION['role'] ?? '') === 'admin';

/** Data used by every front page of the forum (ban notice, unread warnings) */
$forumContext = static function () use ($moderationController, $viewerId, $isAdminUser): array {
    if ($viewerId === 0 || $isAdminUser) {
        return ['ban' => null, 'unreadWarnings' => 0];
    }
    return ['ban' => $moderationController->getBan($viewerId), 'unreadWarnings' => $moderationController->countUnreadWarnings($viewerId)];
};

/** Back to the admin page the form came from */
$adminBack = static function (string $fallback = 'admin_forum') {
    $back = (string) ($_POST['back'] ?? '');
    if (preg_match('/^admin_post:(\d+)$/', $back, $m)) {
        redirect('admin_post', '&id=' . $m[1]);
    }
    if (preg_match('/^admin_forum:(posts|comments|members|warnings)$/', $back, $m)) {
        redirect('admin_forum', '&tab=' . $m[1]);
    }
    redirect($fallback);
};

switch ($action) {

    // ======================= FRONT OFFICE =======================

    // ---------------- list of discussions (public) ----------------
    case 'forum':
        $q     = trim((string) ($_GET['q'] ?? ''));
        $topic = (string) ($_GET['topic'] ?? '');
        $sort  = isset(PostController::SORTS[$_GET['sort'] ?? '']) ? (string) $_GET['sort'] : 'newest';
        $mine  = isset($_GET['mine']) && $viewerId > 0;
        $posts = $postController->search($q, $topic, $mine ? $viewerId : 0, $sort, false, $viewerId);
        $stats = $postController->getStats();
        $flash = AuthController::takeFlash();
        $csrfToken = $authController->getCsrfToken();
        extract($forumContext());
        require __DIR__ . '/../views/forum.php';
        return true;

    // ---------------- one discussion (public) ----------------
    case 'post':
        $post = $postController->findById((int) ($_GET['id'] ?? 0), $viewerId);
        if (!$post || ($post->isHidden() && !$isAdminUser && $post->getUserId() !== $viewerId)) {
            AuthController::flash('error', 'This post does not exist.');
            redirect('forum');
        }
        $comments  = $commentController->getByPost($post->getId(), $viewerId, $isAdminUser);
        $errors    = [];
        $old       = [];
        $flash     = AuthController::takeFlash();
        $csrfToken = $authController->getCsrfToken();
        extract($forumContext());
        require __DIR__ . '/../views/post.php';
        return true;

    // ---------------- public profile of an author ----------------
    case 'forum_profile':
        $author = $postController->getAuthor((int) ($_GET['id'] ?? 0));
        if (!$author) {
            AuthController::flash('error', 'This member does not exist.');
            redirect('forum');
        }
        $posts     = $postController->search('', '', (int) $author['id'], 'newest', false, $viewerId);
        $flash     = AuthController::takeFlash();
        $csrfToken = $authController->getCsrfToken();
        extract($forumContext());
        require __DIR__ . '/../views/forum_profile.php';
        return true;

    // ---------------- image of a post / comment ----------------
    case 'forum_image':
        $name = (string) ($_GET['f'] ?? '');
        if (!ForumImage::isValidName($name) || !$postController->canSeeImage($name, $viewerId, $isAdminUser)) {
            http_response_code(404);
            exit;
        }
        ForumImage::output($name);
        return true;

    // ---------------- create / edit a post ----------------
    case 'post_create':
    case 'post_edit':
        AuthController::requireAuth();
        $editPost = null;
        if ($action === 'post_edit') {
            $editPost = $postController->findById((int) ($_GET['id'] ?? 0));
            if (!$editPost || ($editPost->getUserId() !== $viewerId && !$isAdminUser)) {
                AuthController::flash('error', 'You can only edit your own posts.');
                redirect('forum');
            }
        }
        $errors = [];
        $old = $editPost ? ['title' => $editPost->getTitle(), 'content' => $editPost->getContent(), 'topic' => $editPost->getTopic()] : ['topic' => ''];
        if ($isPost) {
            if ($editPost) {
                $errors = $postController->update($editPost->getId(), $viewerId, $isAdminUser, $_POST, $_FILES['image'] ?? null);
                $targetId = $editPost->getId();
            } else {
                [$errors, $targetId] = $postController->create($_POST, $_FILES['image'] ?? null, $viewerId, $isAdminUser);
            }
            if (empty($errors)) {
                AuthController::flash('success', $editPost ? 'Your post has been updated.'
                    : ($isAdminUser ? 'The post has been published.' : 'Your post has been published. +' . PostController::POST_POINTS . ' green points!'));
                redirect('post', '&id=' . $targetId);
            }
            $old = $_POST;
        }
        $csrfToken = $authController->getCsrfToken();
        extract($forumContext());
        require __DIR__ . '/../views/post_form.php';
        return true;

    case 'post_delete':
        AuthController::requireAuth();
        if ($isPost) {
            $errors = $postController->delete((int) ($_POST['id'] ?? 0), $viewerId, $isAdminUser, $_POST);
            AuthController::flash(empty($errors) ? 'success' : 'error', empty($errors) ? 'The post and its comments have been deleted.' : $errors[0]);
        }
        if ($isAdminUser && str_starts_with((string) ($_POST['back'] ?? ''), 'admin')) {
            redirect('admin_forum');
        }
        redirect('forum');
        return true;

    // ---------------- comments ----------------
    case 'comment_add':
        AuthController::requireAuth();
        $postId = (int) ($_GET['id'] ?? 0);
        if (!$isPost) {
            redirect('post', '&id=' . $postId);
        }
        $errors = $commentController->add($postId, $viewerId, $_POST, $_FILES['image'] ?? null);
        if (empty($errors)) {
            AuthController::flash('success', 'Your comment has been added.');
            redirect('post', '&id=' . $postId . '#comments');
        }
        $post = $postController->findById($postId, $viewerId);
        if (!$post) {
            redirect('forum');
        }
        $comments  = $commentController->getByPost($postId, $viewerId, $isAdminUser);
        $old       = $_POST;
        $flash     = null;
        $csrfToken = $authController->getCsrfToken();
        extract($forumContext());
        require __DIR__ . '/../views/post.php';
        return true;

    case 'comment_edit':
        AuthController::requireAuth();
        $comment = $commentController->findById((int) ($_POST['id'] ?? 0));
        if ($isPost && $comment) {
            $errors = $commentController->update($comment->getId(), $viewerId, $isAdminUser, $_POST, $_FILES['image'] ?? null);
            AuthController::flash(empty($errors) ? 'success' : 'error', empty($errors) ? 'Your comment has been updated.' : $errors[0]);
            redirect('post', '&id=' . $comment->getPostId() . '#comment-' . $comment->getId());
        }
        redirect('forum');
        return true;

    case 'comment_delete':
        AuthController::requireAuth();
        $comment = $commentController->findById((int) ($_POST['id'] ?? 0));
        if ($isPost && $comment) {
            $errors = $commentController->delete($comment->getId(), $viewerId, $isAdminUser, $_POST);
            AuthController::flash(empty($errors) ? 'success' : 'error', empty($errors) ? 'The comment has been deleted.' : $errors[0]);
            if ($isAdminUser && str_starts_with((string) ($_POST['back'] ?? ''), 'admin')) {
                $adminBack();
            }
            redirect('post', '&id=' . $comment->getPostId() . '#comments');
        }
        redirect('forum');
        return true;

    // ---------------- like / dislike (AJAX, JSON) ----------------
    case 'forum_react':
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        if (!$isPost) {
            http_response_code(405);
            echo json_encode(['error' => 'Method not allowed.']);
            exit;
        }
        if ($viewerId === 0) {
            http_response_code(401);
            echo json_encode(['error' => t('Log in to react to the discussions.'), 'login' => 'index.php?action=login']);
            exit;
        }
        if (!$authController->verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            http_response_code(419);
            echo json_encode(['error' => t('Invalid security token. Please reload the page.')]);
            exit;
        }
        try {
            $result = $postController->react((string) ($_POST['type'] ?? ''), (int) ($_POST['id'] ?? 0), $viewerId, (string) ($_POST['reaction'] ?? ''));
            echo json_encode($result);
        } catch (RuntimeException $e) {
            http_response_code(422);
            echo json_encode(['error' => t($e->getMessage())]);
        }
        exit;

    // ---------------- my warnings ----------------
    case 'forum_warnings':
        AuthController::requireAuth();
        $warnings  = $moderationController->getWarningsForUser($viewerId);
        $flash     = AuthController::takeFlash();
        $csrfToken = $authController->getCsrfToken();
        extract($forumContext());
        require __DIR__ . '/../views/forum_warnings.php';
        return true;

    case 'forum_warning_read':
        AuthController::requireAuth();
        if ($isPost) {
            $errors = $moderationController->markWarningsRead($viewerId, (int) ($_POST['id'] ?? 0), $_POST);
            AuthController::flash(empty($errors) ? 'success' : 'error', empty($errors) ? 'Marked as read.' : $errors[0]);
        }
        redirect('forum_warnings');
        return true;

    // ======================= BACK OFFICE =======================
    case 'admin_forum':
        AuthController::requireRole('admin');
        $user   = $authController->findById($viewerId);
        $tab    = in_array($_GET['tab'] ?? '', ['posts', 'comments', 'members', 'warnings'], true) ? (string) $_GET['tab'] : 'posts';
        $q      = trim((string) ($_GET['q'] ?? ''));
        $topic  = (string) ($_GET['topic'] ?? '');
        $status = (string) ($_GET['status'] ?? '');
        $stats  = $postController->getAdminStats();
        $posts = $comments = $members = $warnings = [];
        if ($tab === 'posts') {
            $posts = $postController->search($q, $topic, 0, 'newest', true, 0, $status);
        } elseif ($tab === 'comments') {
            $comments = $commentController->search($q, $status);
        } elseif ($tab === 'members') {
            $members = $moderationController->getMembers($q);
        } else {
            $warnings = $moderationController->getWarningHistory(100);
        }
        $banDurations = ForumModerationController::BAN_DURATIONS;
        $flash     = AuthController::takeFlash();
        $csrfToken = $authController->getCsrfToken();
        require __DIR__ . '/../views/admin_forum.php';
        return true;

    case 'admin_post':
        AuthController::requireRole('admin');
        $user = $authController->findById($viewerId);
        $post = $postController->findById((int) ($_GET['id'] ?? 0));
        if (!$post) {
            AuthController::flash('error', 'This post does not exist.');
            redirect('admin_forum');
        }
        $comments  = $commentController->getByPost($post->getId(), 0, true);
        $flash     = AuthController::takeFlash();
        $csrfToken = $authController->getCsrfToken();
        require __DIR__ . '/../views/admin_post.php';
        return true;

    // ---------------- admin: create / edit a post ----------------
    case 'admin_forum_post_create':
    case 'admin_forum_post_edit':
        AuthController::requireRole('admin');
        $user = $authController->findById($viewerId);
        $editPost = null;
        if ($action === 'admin_forum_post_edit') {
            $editPost = $postController->findById((int) ($_GET['id'] ?? 0));
            if (!$editPost) {
                AuthController::flash('error', 'This post does not exist.');
                redirect('admin_forum');
            }
        }
        $errors = [];
        $old = $editPost
            ? ['title' => $editPost->getTitle(), 'content' => $editPost->getContent(), 'topic' => $editPost->getTopic(), 'status' => $editPost->getStatus()]
            : ['topic' => '', 'status' => 'published'];
        if ($isPost) {
            if ($editPost) {
                $errors = $postController->update($editPost->getId(), $viewerId, true, $_POST, $_FILES['image'] ?? null);
                $targetId = $editPost->getId();
            } else {
                [$errors, $targetId] = $postController->create($_POST, $_FILES['image'] ?? null, $viewerId, true);
            }
            if (empty($errors)) {
                AuthController::flash('success', $editPost ? 'The post has been updated.' : 'The post has been published.');
                redirect('admin_post', '&id=' . $targetId);
            }
            $old = $_POST;
        }
        $csrfToken = $authController->getCsrfToken();
        require __DIR__ . '/../views/admin_forum_post_form.php';
        return true;

    case 'admin_post_status':
        AuthController::requireRole('admin');
        if ($isPost) {
            $status = (string) ($_POST['status'] ?? '');
            $errors = $postController->setStatus((int) ($_POST['id'] ?? 0), $status, $_POST);
            AuthController::flash(empty($errors) ? 'success' : 'error', empty($errors) ? ($status === 'hidden' ? 'The post is now hidden.' : 'The post is now published.') : $errors[0]);
        }
        $adminBack();
        return true;

    // ---------------- admin: create / edit a comment ----------------
    case 'admin_forum_comment_create':
    case 'admin_forum_comment_edit':
        AuthController::requireRole('admin');
        $user = $authController->findById($viewerId);
        $editComment = null;
        if ($action === 'admin_forum_comment_edit') {
            $editComment = $commentController->findById((int) ($_GET['id'] ?? 0));
            if (!$editComment) {
                AuthController::flash('error', 'This comment does not exist.');
                redirect('admin_forum', '&tab=comments');
            }
        }
        $allPosts = $postController->search('', '', 0, 'newest', true);
        $errors = [];
        $old = $editComment
            ? ['content' => $editComment->getContent(), 'status' => $editComment->getStatus(), 'post_id' => $editComment->getPostId()]
            : ['status' => 'published', 'post_id' => (int) ($_GET['post'] ?? 0)];
        if ($isPost) {
            if ($editComment) {
                $errors = $commentController->update($editComment->getId(), $viewerId, true, $_POST, $_FILES['image'] ?? null);
                $targetPost = $editComment->getPostId();
            } else {
                $targetPost = (int) ($_POST['post_id'] ?? 0);
                $errors = $commentController->add($targetPost, $viewerId, $_POST, $_FILES['image'] ?? null, true);
            }
            if (empty($errors)) {
                AuthController::flash('success', $editComment ? 'The comment has been updated.' : 'The comment has been added.');
                redirect('admin_post', '&id=' . $targetPost);
            }
            $old = $_POST;
        }
        $csrfToken = $authController->getCsrfToken();
        require __DIR__ . '/../views/admin_forum_comment_form.php';
        return true;

    case 'admin_comment_status':
        AuthController::requireRole('admin');
        if ($isPost) {
            $status = (string) ($_POST['status'] ?? '');
            $errors = $commentController->setStatus((int) ($_POST['id'] ?? 0), $status, $_POST);
            AuthController::flash(empty($errors) ? 'success' : 'error', empty($errors) ? ($status === 'hidden' ? 'The comment is now hidden.' : 'The comment is now published.') : $errors[0]);
        }
        $adminBack('admin_forum');
        return true;

    // ---------------- admin: warnings and bans ----------------
    case 'admin_forum_warn':
        AuthController::requireRole('admin');
        if ($isPost) {
            $errors = $moderationController->warn((int) ($_POST['user_id'] ?? 0), $viewerId, $_POST);
            AuthController::flash(empty($errors) ? 'success' : 'error', empty($errors) ? 'The warning has been sent.' : $errors[0]);
        }
        $adminBack('admin_forum');
        return true;

    case 'admin_forum_ban':
        AuthController::requireRole('admin');
        if ($isPost) {
            $errors = $moderationController->ban((int) ($_POST['user_id'] ?? 0), $viewerId, $_POST);
            AuthController::flash(empty($errors) ? 'success' : 'error', empty($errors) ? 'The member has been banned from the forum.' : $errors[0]);
        }
        $adminBack('admin_forum');
        return true;

    case 'admin_forum_unban':
        AuthController::requireRole('admin');
        if ($isPost) {
            $errors = $moderationController->unban((int) ($_POST['user_id'] ?? 0), $_POST);
            AuthController::flash(empty($errors) ? 'success' : 'error', empty($errors) ? 'The ban has been lifted.' : $errors[0]);
        }
        $adminBack('admin_forum');
        return true;
}

return false;
