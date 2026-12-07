<?php
declare(strict_types=1);

namespace Controllers;

use Core\Auth;
use Core\Controller;
use Core\I18n;
use Core\Security;
use Core\Validator;
use Models\User;
use PDOException;

final class AuthController extends Controller
{
    public function login(): void
    {
        $this->view('auth/login', ['errors' => [], 'email' => '', 'csrf' => Security::csrfToken()]);
    }

    public function authenticate(): void
    {
        if (!Security::verifyCsrf()) { http_response_code(419); exit(I18n::text('Invalid CSRF token.')); }
        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $model = new User();
        $user = $model->findByEmail($email);
        if (!$user || !password_verify($password, $user['password_hash'])) {
            $this->view('auth/login', ['errors' => ['login' => I18n::text('Invalid email or password.')], 'email' => $email, 'csrf' => Security::csrfToken()]);
            return;
        }
        if ($model->isBanned((int) $user['id'])) {
            $this->view('auth/login', ['errors' => ['login' => I18n::text('This account is blocked or temporarily banned. Contact an administrator.')], 'email' => $email, 'csrf' => Security::csrfToken()]);
            return;
        }
        $model->recordLogin((int) $user['id']);
        Auth::login($user);
        $this->flash('success', I18n::text('Welcome back,') . ' ' . $user['name'] . '!');
        Security::redirect($user['role'] === 'admin' ? 'admin/dashboard' : 'user/dashboard');
    }

    public function register(): void
    {
        $this->view('auth/register', ['errors' => [], 'old' => [], 'csrf' => Security::csrfToken()]);
    }

    public function store(): void
    {
        if (!Security::verifyCsrf()) { http_response_code(419); exit(I18n::text('Invalid CSRF token.')); }
        $errors = Validator::registration($_POST);
        $model = new User();
        $email = trim((string) ($_POST['email'] ?? ''));
        $username = trim((string) ($_POST['username'] ?? ''));
        if ($errors === [] && $model->identityTaken($email, $username)) {
            $errors['email'] = I18n::text('This email or username is already taken.');
        }
        if ($errors !== []) {
            $this->view('auth/register', ['errors' => $errors, 'old' => $_POST, 'csrf' => Security::csrfToken()]);
            return;
        }
        try {
            $id = $model->createAccount($_POST, password_hash((string) $_POST['password'], PASSWORD_DEFAULT));
        } catch (PDOException $exception) {
            if (($exception->errorInfo[1] ?? null) !== 1062) throw $exception;
            $this->view('auth/register', ['errors' => ['email' => I18n::text('This email or username is already taken.')], 'old' => $_POST, 'csrf' => Security::csrfToken()]);
            return;
        }
        $this->flash('success', 'Your Smart Living account is ready. Please log in.');
        Security::redirect('auth/login');
    }

    public function logout(): void
    {
        if (!Security::verifyCsrf()) { http_response_code(419); exit(I18n::text('Invalid CSRF token.')); }
        Auth::logout();
        Security::redirect('forum/index');
    }
}
