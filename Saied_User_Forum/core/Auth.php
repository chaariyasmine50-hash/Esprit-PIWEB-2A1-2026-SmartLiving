<?php
declare(strict_types=1);

namespace Core;

final class Auth
{
    private static ?bool $adminCache = null;

    public static function user(): ?array
    {
        Security::startSession();
        return $_SESSION['user'] ?? null;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function isAdmin(): bool
    {
        if (self::$adminCache !== null) {
            return self::$adminCache;
        }
        $user = self::user();
        if ($user === null) {
            return self::$adminCache = false;
        }
        $freshUser = (new \Models\User())->find((int) $user['id']);
        return self::$adminCache = $freshUser !== null && $freshUser['role'] === 'admin';
    }

    public static function login(array $user): void
    {
        Security::startSession();
        self::$adminCache = null;
        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id' => (int) $user['id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'role' => $user['role'],
            'profile_image_path' => $user['profile_image_path'] ?? null,
            'preferred_language' => $user['preferred_language'] ?? 'en',
            'theme_preference' => $user['theme_preference'] ?? 'system',
        ];
    }

    public static function logout(): void
    {
        Security::startSession();
        self::$adminCache = null;
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
    }

    public static function requireLogin(): void
    {
        $user = self::user();
        if ($user === null) {
            Security::redirect('auth/login');
        }
        $model = new \Models\User();
        if ($model->find((int) $user['id']) === null) {
            self::logout();
            Security::redirect('auth/login');
        }
        if ($model->isBanned((int) $user['id'])) {
            http_response_code(403);
            include dirname(__DIR__) . '/views/errors/403.php';
            exit;
        }
    }

    public static function requireAdmin(): void
    {
        self::requireLogin();
        if (!self::isAdmin()) {
            http_response_code(403);
            include dirname(__DIR__) . '/views/errors/403.php';
            exit;
        }
    }
}

