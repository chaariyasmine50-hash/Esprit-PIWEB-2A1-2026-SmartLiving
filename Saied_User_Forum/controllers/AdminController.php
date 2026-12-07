<?php
declare(strict_types=1);

namespace Controllers;

use Core\Auth;
use Core\Controller;
use Core\ImageUpload;
use Core\I18n;
use Core\Security;
use Core\Validator;
use Models\Comment;
use Models\AdminAnalytics;
use Models\ForumReport;
use Models\Notification;
use Models\Post;
use Models\User;
use RuntimeException;

final class AdminController extends Controller
{
    public function dashboard(): void
    {
        Auth::requireAdmin();
        $userModel = new User();
        $analytics = new AdminAnalytics();
        $this->view('back/forum/dashboard', [
            'stats' => array_merge((new Post())->statistics(), $userModel->dashboardStats(), $analytics->summary()),
            'charts' => $analytics->chartData(),
            'recentPosts' => array_slice((new Post())->all(), 0, 5),
            'recentComments' => array_slice((new Comment())->all(), 0, 5),
            'users' => $userModel->allForAdmin(),
            'recentUsers' => $userModel->latestRegistrations(5),
            'warningHistory' => $userModel->warningHistory(20),
            'user' => Auth::user(),
            'csrf' => Security::csrfToken(),
        ]);
    }

    public function users(): void
    {
        Auth::requireAdmin();
        $role = (string) ($_GET['role'] ?? '');
        $status = (string) ($_GET['status'] ?? '');
        $this->view('back/forum/users', [
            'users' => (new User())->allForAdmin(trim((string) ($_GET['q'] ?? '')), $role, $status),
            'search' => trim((string) ($_GET['q'] ?? '')),
            'role' => in_array($role, ['user', 'admin'], true) ? $role : '',
            'status' => in_array($status, ['active', 'blocked'], true) ? $status : '',
            'csrf' => Security::csrfToken(),
            'user' => Auth::user(),
        ]);
    }

    public function ban(string $id): void
    {
        Auth::requireAdmin();
        if (!Security::verifyCsrf()) { http_response_code(419); exit('Invalid CSRF token.'); }
        $reason = trim((string) ($_POST['reason'] ?? ''));
        $duration = (string) ($_POST['duration'] ?? '');
        $target = (new User())->find((int) $id);
        $allowedDurations = ['permanent' => null, '1' => 1, '7' => 7, '30' => 30, '90' => 90];
        if (!$target || $target['role'] !== 'user' || (int) $id === (int) Auth::user()['id']) {
            $this->flash('error', 'Only user accounts can be banned.');
        } elseif (mb_strlen($reason) < 5 || mb_strlen($reason) > 1000 || !array_key_exists($duration, $allowedDurations)) {
            $this->flash('error', 'Enter a reason of 5–1000 characters and choose a valid ban duration.');
        } else {
            (new User())->ban((int) $id, (int) Auth::user()['id'], $allowedDurations[$duration], $reason);
            (new Notification())->create(
                (int) $id,
                (int) Auth::user()['id'],
                'moderation',
                'An administrator applied an account ban.',
                null,
                null,
                'moderation:ban:' . (int) $id . ':' . time()
            );
            $this->flash('success', 'The user has been banned.');
        }
        Security::redirect('admin/dashboard');
    }

    public function unban(string $id): void
    {
        Auth::requireAdmin();
        if (!Security::verifyCsrf()) { http_response_code(419); exit('Invalid CSRF token.'); }
        $target = (new User())->find((int) $id);
        (new User())->unban((int) $id);
        if ($target) {
            (new Notification())->create(
                (int) $id,
                (int) Auth::user()['id'],
                'moderation',
                'An administrator restored your account access.',
                null,
                null,
                'moderation:unban:' . (int) $id . ':' . time()
            );
        }
        $this->flash('success', 'The user has been unbanned.');
        Security::redirect('admin/dashboard');
    }

    public function warn(string $id): void
    {
        Auth::requireAdmin();
        if (!Security::verifyCsrf()) { http_response_code(419); exit('Invalid CSRF token.'); }
        $reason = trim((string) ($_POST['reason'] ?? ''));
        $target = (new User())->find((int) $id);
        if (!$target || mb_strlen($reason) < 5 || mb_strlen($reason) > 1000) {
            $this->flash('error', 'Choose a valid user and enter a warning reason of 5–1000 characters.');
        } else {
            (new User())->createWarning((int) $id, (int) Auth::user()['id'], $reason);
            $this->flash('success', 'Warning sent to ' . $target['name'] . '.');
        }
        Security::redirect('admin/dashboard');
    }

    public function posts(): void
    {
        Auth::requireAdmin();
        $this->view('back/forum/posts', ['posts' => (new Post())->all(), 'user' => Auth::user(), 'csrf' => Security::csrfToken()]);
    }

    public function comments(): void
    {
        Auth::requireAdmin();
        $this->view('back/forum/comments', ['comments' => (new Comment())->all(), 'user' => Auth::user(), 'csrf' => Security::csrfToken()]);
    }

    public function moderation(): void
    {
        Auth::requireAdmin();
        $userModel = new User();
        $this->view('back/forum/moderation', [
            'users' => $userModel->allForAdmin(),
            'warningHistory' => $userModel->warningHistory(50),
            'user' => Auth::user(),
            'csrf' => Security::csrfToken(),
        ]);
    }

    public function reports(): void
    {
        Auth::requireAdmin();
        $this->view('back/forum/reports', [
            'reports' => (new ForumReport())->all(),
            'user' => Auth::user(),
            'csrf' => Security::csrfToken(),
        ]);
    }

    public function reviewReport(string $id): void
    {
        Auth::requireAdmin();
        if (!Security::verifyCsrf()) { http_response_code(419); exit('Invalid CSRF token.'); }
        $status = $_POST['status'] ?? '';
        if (!in_array($status, ['open', 'reviewed', 'resolved', 'dismissed'], true)) {
            $this->flash('error', 'Choose a valid report status.');
        } else {
            (new ForumReport())->review((int) $id, $status, (int) Auth::user()['id']);
            $this->flash('success', 'Report status updated.');
        }
        Security::redirect('admin/reports');
    }

    public function createPost(): void
    {
        Auth::requireAdmin();
        $this->view('back/forum/create-post', ['errors' => [], 'old' => [], 'user' => Auth::user(), 'csrf' => Security::csrfToken()]);
    }

    public function storePost(): void
    {
        Auth::requireAdmin();
        if (!Security::verifyCsrf()) { http_response_code(419); exit('Invalid CSRF token.'); }
        $errors = Validator::post($_POST);
        $imagePath = null;
        if ($errors === []) {
            try {
                $imagePath = ImageUpload::store($_FILES['image'] ?? null);
            } catch (RuntimeException $exception) {
                $errors['image'] = $exception->getMessage();
            }
        }
        if ($errors !== []) {
            $this->view('back/forum/create-post', ['errors' => $errors, 'old' => $_POST, 'user' => Auth::user(), 'csrf' => Security::csrfToken()]);
            return;
        }
        $status = (($_POST['status'] ?? 'published') === 'hidden') ? 'hidden' : 'published';
        (new Post())->create((int) Auth::user()['id'], trim((string) $_POST['title']), trim((string) $_POST['content']), $status, $imagePath);
        $this->flash('success', 'Post created from the dashboard.');
        Security::redirect('admin/posts');
    }

    public function editPost(string $id): void
    {
        Auth::requireAdmin();
        $post = (new Post())->find((int) $id);
        if (!$post) { http_response_code(404); $this->view('errors/404'); return; }
        $this->view('back/forum/edit-post', ['post' => $post, 'errors' => [], 'user' => Auth::user(), 'csrf' => Security::csrfToken()]);
    }

    public function updatePost(string $id): void
    {
        Auth::requireAdmin();
        if (!Security::verifyCsrf()) { http_response_code(419); exit('Invalid CSRF token.'); }
        $model = new Post();
        $post = $model->find((int) $id);
        if (!$post) { http_response_code(404); $this->view('errors/404'); return; }
        $errors = Validator::post($_POST);
        $imagePath = null;
        $replaceImage = isset($_FILES['image']) && ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
        if ($errors === [] && $replaceImage) {
            try {
                $imagePath = ImageUpload::store($_FILES['image']);
            } catch (RuntimeException $exception) {
                $errors['image'] = $exception->getMessage();
            }
        }
        if ($errors !== []) {
            $this->view('back/forum/edit-post', ['post' => $post, 'errors' => $errors, 'user' => Auth::user(), 'csrf' => Security::csrfToken()]);
            return;
        }
        $model->update((int) $id, trim((string) $_POST['title']), trim((string) $_POST['content']), $imagePath, $replaceImage);
        $model->setStatus((int) $id, (($_POST['status'] ?? 'published') === 'hidden') ? 'hidden' : 'published');
        $this->flash('success', 'Post updated.');
        Security::redirect('admin/posts');
    }

    public function deletePost(string $id): void
    {
        Auth::requireAdmin();
        if (!Security::verifyCsrf()) { http_response_code(419); exit('Invalid CSRF token.'); }
        (new Post())->delete((int) $id);
        $this->flash('success', 'Post deleted.');
        Security::redirect('admin/posts');
    }

    public function statusPost(string $id): void
    {
        Auth::requireAdmin();
        if (!Security::verifyCsrf()) { http_response_code(419); exit('Invalid CSRF token.'); }
        $post = (new Post())->find((int) $id);
        $status = ($_POST['status'] ?? 'hidden') === 'published' ? 'published' : 'hidden';
        (new Post())->setStatus((int) $id, $status);
        if ($post && $status === 'hidden') {
            (new Notification())->create(
                (int) $post['user_id'],
                (int) Auth::user()['id'],
                'moderation',
                'An administrator hid your discussion.',
                null,
                null,
                'moderation:hide-post:' . (int) $id . ':' . time()
            );
        }
        $this->flash('success', 'Post status updated.');
        Security::redirect('admin/posts');
    }

    public function createComment(): void
    {
        Auth::requireAdmin();
        $post = (new Post())->all();
        $this->view('back/forum/create-comment', ['posts' => $post, 'errors' => [], 'old' => [], 'user' => Auth::user(), 'csrf' => Security::csrfToken()]);
    }

    public function storeComment(): void
    {
        Auth::requireAdmin();
        if (!Security::verifyCsrf()) { http_response_code(419); exit('Invalid CSRF token.'); }
        $postId = (int) ($_POST['post_id'] ?? 0);
        $errors = Validator::comment($_POST);
        if (!(new Post())->find($postId)) $errors['post_id'] = I18n::text('A valid post is required.');
        $imagePath = null;
        if ($errors === []) {
            try {
                $imagePath = ImageUpload::store($_FILES['image'] ?? null);
            } catch (RuntimeException $exception) {
                $errors['image'] = $exception->getMessage();
            }
        }
        if ($errors !== []) {
            $this->view('back/forum/create-comment', ['posts' => (new Post())->all(), 'errors' => $errors, 'old' => $_POST, 'user' => Auth::user(), 'csrf' => Security::csrfToken()]);
            return;
        }
        $status = (($_POST['status'] ?? 'published') === 'hidden') ? 'hidden' : 'published';
        (new Comment())->create($postId, (int) Auth::user()['id'], trim((string) $_POST['content']), $status, $imagePath);
        $this->flash('success', 'Comment created.');
        Security::redirect('admin/comments');
    }

    public function editComment(string $id): void
    {
        Auth::requireAdmin();
        $comment = (new Comment())->find((int) $id);
        if (!$comment) { http_response_code(404); $this->view('errors/404'); return; }
        $this->view('back/forum/edit-comment', ['comment' => $comment, 'posts' => (new Post())->all(), 'errors' => [], 'user' => Auth::user(), 'csrf' => Security::csrfToken()]);
    }

    public function updateComment(string $id): void
    {
        Auth::requireAdmin();
        if (!Security::verifyCsrf()) { http_response_code(419); exit('Invalid CSRF token.'); }
        $model = new Comment();
        $comment = $model->find((int) $id);
        if (!$comment) { http_response_code(404); $this->view('errors/404'); return; }
        $errors = Validator::comment($_POST);
        $imagePath = null;
        $replaceImage = isset($_FILES['image']) && ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
        if ($errors === [] && $replaceImage) {
            try {
                $imagePath = ImageUpload::store($_FILES['image']);
            } catch (RuntimeException $exception) {
                $errors['image'] = $exception->getMessage();
            }
        }
        if ($errors !== []) {
            $this->view('back/forum/edit-comment', ['comment' => $comment, 'posts' => (new Post())->all(), 'errors' => $errors, 'user' => Auth::user(), 'csrf' => Security::csrfToken()]);
            return;
        }
        $model->update((int) $id, trim((string) $_POST['content']), $imagePath, $replaceImage);
        $model->setStatus((int) $id, (($_POST['status'] ?? 'published') === 'hidden') ? 'hidden' : 'published');
        $this->flash('success', 'Comment updated.');
        Security::redirect('admin/comments');
    }

    public function deleteComment(string $id): void
    {
        Auth::requireAdmin();
        if (!Security::verifyCsrf()) { http_response_code(419); exit('Invalid CSRF token.'); }
        (new Comment())->delete((int) $id);
        $this->flash('success', 'Comment deleted.');
        Security::redirect('admin/comments');
    }

    public function statusComment(string $id): void
    {
        Auth::requireAdmin();
        if (!Security::verifyCsrf()) { http_response_code(419); exit('Invalid CSRF token.'); }
        $comment = (new Comment())->find((int) $id);
        $status = ($_POST['status'] ?? 'hidden') === 'published' ? 'published' : 'hidden';
        (new Comment())->setStatus((int) $id, $status);
        if ($comment && $status === 'hidden') {
            (new Notification())->create(
                (int) $comment['user_id'],
                (int) Auth::user()['id'],
                'moderation',
                'An administrator hid your comment.',
                (int) $comment['post_id'],
                (int) $id,
                'moderation:hide-comment:' . (int) $id . ':' . time()
            );
        }
        $this->flash('success', 'Comment status updated.');
        Security::redirect('admin/comments');
    }
}

