<?php
declare(strict_types=1);

namespace Controllers;

use Core\Auth;
use Core\Controller;
use Core\ImageUpload;
use Core\Security;
use Core\Validator;
use Models\User;
use PDOException;
use RuntimeException;

/** Smart Living user module: self-service + admin CRUD, one shared users table. */
final class UserController extends Controller
{
    private function requirePost(): void
    {
        if (!Security::verifyCsrf()) { http_response_code(419); exit('Invalid CSRF token.'); }
    }

    private function notFound(): void
    {
        http_response_code(404);
        $this->view('errors/404');
    }

    public function profile(): void
    {
        Auth::requireLogin();
        $this->profileView();
    }

    public function dashboard(): void
    {
        Auth::requireLogin();
        $account = (new User())->find((int) Auth::user()['id']);
        if (!$account) {
            Auth::logout();
            Security::redirect('auth/login');
        }
        $this->view('user/dashboard', [
            'account' => $account,
            'user' => Auth::user(),
        ]);
    }

    private function profileView(array $errors = [], array $passwordErrors = [], array $deleteErrors = [], array $old = []): void
    {
        $this->view('user/profile', [
            'account' => (new User())->find((int) Auth::user()['id']),
            'errors' => $errors,
            'passwordErrors' => $passwordErrors,
            'deleteErrors' => $deleteErrors,
            'old' => $old,
            'csrf' => Security::csrfToken(),
        ]);
    }

    public function updateProfile(): void
    {
        Auth::requireLogin();
        $this->requirePost();
        $model = new User();
        $id = (int) Auth::user()['id'];
        $errors = Validator::identity($_POST);
        if ($errors === [] && $model->identityTaken(trim((string) $_POST['email']), trim((string) $_POST['username']), $id)) {
            $errors['email'] = 'Email or username already taken.';
        }
        $biography = trim((string) ($_POST['biography'] ?? ''));
        if (mb_strlen($biography) > 500) $errors['biography'] = 'Biography cannot exceed 500 characters.';
        $language = (string) ($_POST['preferred_language'] ?? 'en');
        if (!in_array($language, ['en', 'fr', 'ar'], true)) $errors['preferred_language'] = 'Choose a supported language.';
        $theme = (string) ($_POST['theme_preference'] ?? 'system');
        if (!in_array($theme, ['system', 'light', 'dark'], true)) $errors['theme_preference'] = 'Choose a supported theme.';
        if ($errors !== []) { $this->profileView($errors, [], [], $_POST); return; }
        $profileImagePath = null;
        $coverImagePath = null;
        try {
            $profileImagePath = ImageUpload::store($_FILES['profile_image'] ?? null);
            $coverImagePath = ImageUpload::store($_FILES['cover_image'] ?? null);
        } catch (RuntimeException $exception) {
            ImageUpload::discard($profileImagePath);
            ImageUpload::discard($coverImagePath);
            $this->profileView(['image' => $exception->getMessage()], [], [], $_POST);
            return;
        }
        try {
            $model->updateSelfProfile($id, $_POST, $biography, $language, $theme, $profileImagePath, $coverImagePath);
        } catch (PDOException $exception) {
            ImageUpload::discard($profileImagePath);
            ImageUpload::discard($coverImagePath);
            if (($exception->errorInfo[1] ?? null) !== 1062) throw $exception;
            $this->profileView(['email' => 'Email or username already taken.'], [], [], $_POST);
            return;
        }
        Auth::login($model->find($id));
        $_SESSION['locale'] = $language;
        $this->flash('success', 'Profile updated.');
        Security::redirect('user/profile');
    }

    public function setLanguage(): void
    {
        Auth::requireLogin();
        $this->requirePost();
        $language = $_POST['language'] ?? '';
        if (!is_string($language) || !in_array($language, ['en', 'fr', 'ar'], true)) {
            $this->flash('error', 'Choose a supported language.');
            Security::redirect('forum/index');
        }
        $model = new User();
        $userId = (int) Auth::user()['id'];
        $model->setLanguagePreference($userId, $language);
        Auth::login($model->find($userId));
        $_SESSION['locale'] = $language;
        Security::redirect(($_POST['return_to'] ?? '') === 'admin' && Auth::isAdmin() ? 'admin/dashboard' : 'forum/index');
    }

    public function setTheme(): void
    {
        Auth::requireLogin();
        if (!Security::verifyCsrf()) {
            http_response_code(419);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['error' => 'Invalid CSRF token.']);
            return;
        }
        $theme = $_POST['theme'] ?? '';
        if (!is_string($theme) || !in_array($theme, ['system', 'light', 'dark'], true)) {
            http_response_code(422);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['error' => 'Choose a supported theme.']);
            return;
        }
        (new User())->setThemePreference((int) Auth::user()['id'], $theme);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['saved' => true]);
    }

    public function changePassword(): void
    {
        Auth::requireLogin();
        $this->requirePost();
        $model = new User();
        $id = (int) Auth::user()['id'];
        $account = $model->find($id);
        $errors = [];
        if (!password_verify((string) ($_POST['current_password'] ?? ''), $account['password_hash'])) {
            $errors['current_password'] = 'Current password is incorrect.';
        }
        $errors = array_merge($errors, Validator::password((string) ($_POST['new_password'] ?? ''), (string) ($_POST['new_password_confirm'] ?? '')));
        if ($errors !== []) { $this->profileView([], $errors); return; }
        $model->updatePassword($id, (string) $_POST['new_password']);
        session_regenerate_id(true);
        $this->flash('success', 'Password changed successfully.');
        Security::redirect('user/profile');
    }

    public function deleteAccount(): void
    {
        Auth::requireLogin();
        $this->requirePost();
        $model = new User();
        $id = (int) Auth::user()['id'];
        $account = $model->find($id);
        if (!password_verify((string) ($_POST['password'] ?? ''), $account['password_hash'])) {
            $this->profileView([], [], ['password' => 'Incorrect password.']);
            return;
        }
        if ($account['role'] === 'admin' && $model->countAdmins() <= 1) {
            $this->profileView([], [], ['account' => 'The last administrator cannot delete their account.']);
            return;
        }
        $model->delete($id);
        Auth::logout();
        Security::redirect('forum/index');
    }

    public function create(): void
    {
        Auth::requireAdmin();
        $this->formView(null);
    }

    private function formView(?array $account, array $errors = [], array $old = []): void
    {
        $this->view('back/forum/user-form', [
            'account' => $account, 'errors' => $errors, 'old' => $old,
            'csrf' => Security::csrfToken(), 'user' => Auth::user(),
        ]);
    }

    private function managedErrors(bool $isCreate): array
    {
        $errors = Validator::identity($_POST);
        if ($isCreate || trim((string) ($_POST['password'] ?? '')) !== '') {
            $errors = array_merge($errors, Validator::password((string) ($_POST['password'] ?? ''), (string) ($_POST['password_confirm'] ?? '')));
        }
        if (!in_array((string) ($_POST['role'] ?? ''), ['user', 'admin'], true)) $errors['role'] = 'Choose a valid role.';
        if (!in_array((string) ($_POST['status'] ?? ''), ['active', 'blocked'], true)) $errors['status'] = 'Choose a valid status.';
        $points = trim((string) ($_POST['points'] ?? '0'));
        if (!preg_match('/^\d{1,7}$/', $points)) $errors['points'] = 'Points must be 0–9999999.';
        return $errors;
    }

    public function store(): void
    {
        Auth::requireAdmin();
        $this->requirePost();
        $errors = $this->managedErrors(true);
        $model = new User();
        if ($errors === [] && $model->identityTaken(trim((string) $_POST['email']), trim((string) $_POST['username']))) {
            $errors['email'] = 'Email or username already taken.';
        }
        if ($errors !== []) { $this->formView(null, $errors, $_POST); return; }
        try {
            $model->createAccount($_POST, password_hash((string) $_POST['password'], PASSWORD_DEFAULT), (string) $_POST['role'], (string) $_POST['status'], (int) $_POST['points']);
        } catch (PDOException $exception) {
            if (($exception->errorInfo[1] ?? null) !== 1062) throw $exception;
            $this->formView(null, ['email' => 'Email or username already taken.'], $_POST);
            return;
        }
        $this->flash('success', 'User created.');
        Security::redirect('admin/users');
    }

    public function edit(string $id): void
    {
        Auth::requireAdmin();
        $account = (new User())->find((int) $id);
        if (!$account) { $this->notFound(); return; }
        $this->formView($account);
    }

    public function update(string $id): void
    {
        Auth::requireAdmin();
        $this->requirePost();
        $model = new User();
        $account = $model->find((int) $id);
        if (!$account) { $this->notFound(); return; }
        $errors = $this->managedErrors(false);
        if ((int) $id === (int) Auth::user()['id'] && (($_POST['role'] ?? '') !== 'admin' || ($_POST['status'] ?? '') !== 'active')) {
            $errors['role'] = 'You cannot demote or block yourself.';
        }
        if ($account['role'] === 'admin' && ($_POST['role'] ?? '') !== 'admin' && $model->countAdmins() <= 1) {
            $errors['role'] = 'The last administrator cannot be demoted.';
        }
        if ($errors === [] && $model->identityTaken(trim((string) $_POST['email']), trim((string) $_POST['username']), (int) $id)) {
            $errors['email'] = 'Email or username already taken.';
        }
        if ($errors !== []) { $this->formView($account, $errors, $_POST); return; }
        try {
            $model->updateManaged((int) $id, $_POST);
        } catch (PDOException $exception) {
            if (($exception->errorInfo[1] ?? null) !== 1062) throw $exception;
            $this->formView($account, ['email' => 'Email or username already taken.'], $_POST);
            return;
        }
        if (trim((string) ($_POST['password'] ?? '')) !== '') $model->updatePassword((int) $id, (string) $_POST['password']);
        if ((int) $id === (int) Auth::user()['id']) Auth::login($model->find((int) $id));
        $this->flash('success', 'User updated.');
        Security::redirect('admin/users');
    }

    public function toggleStatus(string $id): void
    {
        Auth::requireAdmin();
        $this->requirePost();
        $model = new User();
        $account = $model->find((int) $id);
        if (!$account) { $this->notFound(); return; }
        if ((int) $id === (int) Auth::user()['id']) {
            $this->flash('error', 'You cannot block your own account.');
        } else {
            $model->setStatus((int) $id, $account['status'] === 'blocked' ? 'active' : 'blocked');
            $this->flash('success', 'Account status updated.');
        }
        Security::redirect('admin/users');
    }

    public function delete(string $id): void
    {
        Auth::requireAdmin();
        $this->requirePost();
        $model = new User();
        $account = $model->find((int) $id);
        if (!$account) { $this->notFound(); return; }
        if ((int) $id === (int) Auth::user()['id'] || ($account['role'] === 'admin' && $model->countAdmins() <= 1)) {
            $this->flash('error', 'You cannot delete yourself or the last administrator.');
        } else {
            $model->delete((int) $id);
            $this->flash('success', 'User deleted. Related forum content is also removed.');
        }
        Security::redirect('admin/users');
    }
}
