<?php
declare(strict_types=1);

namespace Controllers;

use Core\Auth;
use Core\Controller;
use Core\ImageUpload;
use Core\I18n;
use Core\Security;
use Core\Validator;
use Models\Bookmark;
use Models\Achievement;
use Models\Comment;
use Models\Post;
use Models\User;
use RuntimeException;

final class ForumController extends Controller
{
    public function index(): void
    {
        $postModel = new Post();
        $filters = $this->forumFilters($postModel);
        $user = Auth::user();
        $userId = $user ? (int) $user['id'] : null;
        $search = $filters['search'];
        $locale = I18n::locale();
        $this->view('front/forum/index', [
            'posts' => $postModel->allPublished($search, 50, 0, $userId, null, $filters['categoryId'], $filters['sort'], false, $locale),
            'stats' => $postModel->statistics(),
            'search' => $search,
            'categories' => $postModel->categories($locale),
            'categoryId' => $filters['categoryId'],
            'sort' => $filters['sort'],
            'savedOnly' => false,
            'user' => $user,
            'csrf' => Security::csrfToken(),
        ]);
    }

    public function saved(): void
    {
        Auth::requireLogin();
        $postModel = new Post();
        $filters = $this->forumFilters($postModel);
        $user = Auth::user();
        $locale = I18n::locale();
        $this->view('front/forum/index', [
            'posts' => $postModel->allPublished(
                $filters['search'],
                50,
                0,
                (int) $user['id'],
                null,
                $filters['categoryId'],
                $filters['sort'],
                true,
                $locale
            ),
            'stats' => $postModel->statistics(),
            'search' => $filters['search'],
            'categories' => $postModel->categories($locale),
            'categoryId' => $filters['categoryId'],
            'sort' => $filters['sort'],
            'savedOnly' => true,
            'user' => $user,
            'csrf' => Security::csrfToken(),
        ]);
    }

    public function bookmark(string $id): void
    {
        Auth::requireLogin();
        if (!Security::verifyCsrf()) { http_response_code(419); exit('Invalid CSRF token.'); }
        $returnToSaved = ($_POST['return_to'] ?? '') === 'saved';
        try {
            $saved = (new Bookmark())->toggle((int) $id, (int) Auth::user()['id']);
            $this->flash('success', $saved ? 'Discussion saved.' : 'Discussion removed from saved posts.');
        } catch (RuntimeException $exception) {
            $this->flash('error', $exception->getMessage());
        }
        Security::redirect($returnToSaved ? 'forum/saved' : 'forum/index');
    }

    public function details(string $id): void
    {
        $user = Auth::user();
        $post = (new Post())->findPublished((int) $id, $user ? (int) $user['id'] : null, I18n::locale());
        if (!$post) {
            http_response_code(404);
            $this->view('errors/404');
            return;
        }
        $this->view('front/forum/details', [
            'post' => $post,
            'comments' => (new Comment())->forPost((int) $id, $user ? (int) $user['id'] : null),
            'user' => $user,
            'csrf' => Security::csrfToken(),
            'errors' => [],
        ]);
    }

    public function profile(string $id): void
    {
        $profile = (new User())->publicProfile((int) $id);
        if (!$profile) {
            http_response_code(404);
            $this->view('errors/404');
            return;
        }
        $viewer = Auth::user();
        $this->view('front/forum/profile', [
            'profile' => $profile,
            'posts' => (new Post())->allPublished('', 20, 0, $viewer ? (int) $viewer['id'] : null, (int) $profile['id'], null, 'newest', false, I18n::locale()),
            'achievements' => (new Achievement())->forUser((int) $profile['id']),
            'user' => $viewer,
        ]);
    }

    public function create(): void
    {
        Auth::requireLogin();
        $this->view('front/forum/create', [
            'errors' => [],
            'old' => [],
            'categories' => (new Post())->categories(I18n::locale()),
            'user' => Auth::user(),
            'csrf' => Security::csrfToken(),
        ]);
    }

    public function store(): void
    {
        Auth::requireLogin();
        if (!Security::verifyCsrf()) { http_response_code(419); exit('Invalid CSRF token.'); }
        $postModel = new Post();
        $errors = Validator::post($_POST);
        $categoryId = $this->requestedCategory($_POST, $postModel, $errors);
        $imagePath = null;
        if ($errors === []) {
            try {
                $imagePath = ImageUpload::store($_FILES['image'] ?? null);
            } catch (RuntimeException $exception) {
                $errors['image'] = $exception->getMessage();
            }
        }
        if ($errors !== []) {
            $this->view('front/forum/create', [
                'errors' => $errors,
                'old' => $_POST,
                'categories' => $postModel->categories(I18n::locale()),
                'user' => Auth::user(),
                'csrf' => Security::csrfToken(),
            ]);
            return;
        }
        $id = $postModel->create(
            (int) Auth::user()['id'],
            trim((string) $_POST['title']),
            trim((string) $_POST['content']),
            'published',
            $imagePath,
            $categoryId
        );
        $this->flash('success', 'Post published successfully.');
        Security::redirect('forum/details/' . $id);
    }

    public function edit(string $id): void
    {
        Auth::requireLogin();
        $post = (new Post())->find((int) $id);
        $user = Auth::user();
        if (!$post || (!Auth::isAdmin() && (int) $post['user_id'] !== (int) $user['id'])) {
            http_response_code(403);
            $this->view('errors/403');
            return;
        }
        $this->view('front/forum/edit', [
            'post' => $post,
            'errors' => [],
            'old' => [],
            'categories' => (new Post())->categories(I18n::locale()),
            'user' => $user,
            'csrf' => Security::csrfToken(),
        ]);
    }

    public function update(string $id): void
    {
        Auth::requireLogin();
        if (!Security::verifyCsrf()) { http_response_code(419); exit('Invalid CSRF token.'); }
        $postModel = new Post();
        $post = $postModel->find((int) $id);
        $user = Auth::user();
        if (!$post || (!Auth::isAdmin() && (int) $post['user_id'] !== (int) $user['id'])) {
            http_response_code(403); $this->view('errors/403'); return;
        }
        $errors = Validator::post($_POST);
        $categoryId = $this->requestedCategory($_POST, $postModel, $errors);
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
            $this->view('front/forum/edit', [
                'post' => $post,
                'errors' => $errors,
                'old' => $_POST,
                'categories' => $postModel->categories(I18n::locale()),
                'user' => $user,
                'csrf' => Security::csrfToken(),
            ]);
            return;
        }
        $postModel->update(
            (int) $id,
            trim((string) $_POST['title']),
            trim((string) $_POST['content']),
            $imagePath,
            $replaceImage,
            $categoryId,
            true
        );
        $this->flash('success', 'Post updated successfully.');
        Security::redirect('forum/details/' . $id);
    }

    public function delete(string $id): void
    {
        Auth::requireLogin();
        if (!Security::verifyCsrf()) { http_response_code(419); exit('Invalid CSRF token.'); }
        $postModel = new Post();
        $post = $postModel->find((int) $id);
        $user = Auth::user();
        if (!$post || (!Auth::isAdmin() && (int) $post['user_id'] !== (int) $user['id'])) {
            http_response_code(403); $this->view('errors/403'); return;
        }
        $postModel->delete((int) $id);
        $this->flash('success', 'Post and its related comments were deleted.');
        Security::redirect('forum/index');
    }

    public function warnings(): void
    {
        Auth::requireLogin();
        $userId = (int) Auth::user()['id'];
        $userModel = new User();
        $warnings = $userModel->warningsForUser($userId);
        $this->view('front/forum/warnings', [
            'warnings' => $warnings,
            'user' => Auth::user(),
            'csrf' => Security::csrfToken(),
        ]);
    }

    public function readWarnings(): void
    {
        Auth::requireLogin();
        if (!Security::verifyCsrf()) { http_response_code(419); exit('Invalid CSRF token.'); }
        (new User())->markWarningsRead((int) Auth::user()['id']);
        Security::redirect('forum/warnings');
    }

    private function requestedCategory(array $input, Post $postModel, array &$errors): ?int
    {
        $rawValue = $input['category_id'] ?? '';
        if (!is_string($rawValue) && !is_int($rawValue)) {
            $errors['category_id'] = 'Select a valid community category.';
            return null;
        }
        $value = trim((string) $rawValue);
        if ($value === '') {
            return null;
        }
        $categoryId = filter_var($value, FILTER_VALIDATE_INT);
        if (!$categoryId || !$postModel->hasCategory($categoryId)) {
            $errors['category_id'] = 'Select a valid community category.';
            return null;
        }
        return $categoryId;
    }

    private function forumFilters(Post $postModel): array
    {
        $rawSearch = $_GET['q'] ?? '';
        $search = is_string($rawSearch) ? mb_substr(trim($rawSearch), 0, 200) : '';
        $rawCategory = $_GET['category_id'] ?? '';
        $categoryId = is_scalar($rawCategory) && (string) $rawCategory !== ''
            ? filter_var((string) $rawCategory, FILTER_VALIDATE_INT)
            : null;
        if (!$categoryId || !$postModel->hasCategory((int) $categoryId)) {
            $categoryId = null;
        }
        $rawSort = $_GET['sort'] ?? 'newest';
        $sort = is_string($rawSort) && in_array($rawSort, ['newest', 'oldest', 'popular'], true)
            ? $rawSort
            : 'newest';

        return [
            'search' => $search,
            'categoryId' => $categoryId ? (int) $categoryId : null,
            'sort' => $sort,
        ];
    }

}

