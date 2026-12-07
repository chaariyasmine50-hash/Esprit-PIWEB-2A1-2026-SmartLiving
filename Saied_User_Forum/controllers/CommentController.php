<?php
declare(strict_types=1);

namespace Controllers;

use Core\Auth;
use Core\Controller;
use Core\ImageUpload;
use Core\Security;
use Core\Validator;
use Models\Comment;
use Models\Notification;
use Models\Post;
use RuntimeException;

final class CommentController extends Controller
{
    public function store(): void
    {
        Auth::requireLogin();
        if (!Security::verifyCsrf()) { http_response_code(419); exit('Invalid CSRF token.'); }
        $postId = (int) ($_POST['post_id'] ?? 0);
        $post = (new Post())->findPublished($postId);
        $errors = Validator::comment($_POST);
        $parentId = null;
        $parentComment = null;
        $rawParentId = $_POST['parent_id'] ?? '';
        if ($rawParentId !== '') {
            $validatedParentId = is_scalar($rawParentId) ? filter_var((string) $rawParentId, FILTER_VALIDATE_INT) : false;
            if (!$validatedParentId || $validatedParentId < 1) {
                $errors['parent_id'] = 'Select a valid comment to reply to.';
            } else {
                $parentId = (int) $validatedParentId;
                $parentComment = (new Comment())->find($parentId);
                if (!$parentComment || (int) $parentComment['post_id'] !== $postId || $parentComment['status'] !== 'published') {
                    $errors['parent_id'] = 'That comment is no longer available for replies.';
                }
            }
        }
        $imagePath = null;
        if (!$post) $errors['post'] = 'The related post does not exist or is hidden.';
        if ($errors === []) {
            try {
                $imagePath = ImageUpload::store($_FILES['image'] ?? null);
            } catch (RuntimeException $exception) {
                $errors['image'] = $exception->getMessage();
            }
        }
        if ($errors !== []) {
            $errors['old'] = trim((string) ($_POST['content'] ?? ''));
            $errors['old_parent'] = $parentId;
            $_SESSION['comment_errors'] = $errors;
            Security::redirect('forum/details/' . $postId);
        }
        $actor = Auth::user();
        $actorId = (int) $actor['id'];
        $commentId = (new Comment())->create(
            $postId,
            $actorId,
            trim((string) $_POST['content']),
            'published',
            $imagePath,
            $parentId
        );
        $notifications = new Notification();
        if ($parentComment) {
            $notifications->create(
                (int) $parentComment['user_id'],
                $actorId,
                'reply',
                $actor['name'] . ' replied to your comment.',
                $postId,
                $commentId,
                'reply:' . $commentId . ':parent'
            );
        } else {
            $notifications->create(
                (int) $post['user_id'],
                $actorId,
                'comment',
                $actor['name'] . ' commented on your discussion.',
                $postId,
                $commentId,
                'comment:' . $commentId . ':post-owner'
            );
        }
        $this->flash('success', 'Comment posted successfully.');
        Security::redirect('forum/details/' . $postId);
    }

    public function update(string $id): void
    {
        Auth::requireLogin();
        if (!Security::verifyCsrf()) { http_response_code(419); exit('Invalid CSRF token.'); }
        $model = new Comment();
        $comment = $model->find((int) $id);
        $user = Auth::user();
        if (!$comment || (!Auth::isAdmin() && (int) $comment['user_id'] !== (int) $user['id'])) {
            http_response_code(403); $this->view('errors/403'); return;
        }
        $errors = Validator::comment($_POST);
        if ($errors !== []) {
            $_SESSION['comment_errors'] = $errors;
            Security::redirect('forum/details/' . $comment['post_id']);
        }
        $imagePath = null;
        try {
            $imagePath = ImageUpload::store($_FILES['image'] ?? null);
        } catch (RuntimeException $exception) {
            $_SESSION['comment_errors'] = ['image' => $exception->getMessage()];
            Security::redirect('forum/details/' . $comment['post_id']);
        }
        $model->update((int) $id, trim((string) $_POST['content']), $imagePath, isset($_FILES['image']) && ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE);
        $this->flash('success', 'Comment updated successfully.');
        Security::redirect('forum/details/' . $comment['post_id']);
    }

    public function delete(string $id): void
    {
        Auth::requireLogin();
        if (!Security::verifyCsrf()) { http_response_code(419); exit('Invalid CSRF token.'); }
        $model = new Comment();
        $comment = $model->find((int) $id);
        $user = Auth::user();
        if (!$comment || (!Auth::isAdmin() && (int) $comment['user_id'] !== (int) $user['id'])) {
            http_response_code(403); $this->view('errors/403'); return;
        }
        $model->delete((int) $id);
        $this->flash('success', 'Comment deleted successfully.');
        Security::redirect('forum/details/' . $comment['post_id']);
    }
}

