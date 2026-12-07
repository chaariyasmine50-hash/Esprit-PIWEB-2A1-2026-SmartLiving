<?php
declare(strict_types=1);

namespace Core;

final class Security
{
    public static function startSession(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            ini_set('session.use_strict_mode', '1');
            if (defined('APP_SESSION_NAME')) {
                session_name(APP_SESSION_NAME);
            }
            $appPath = defined('APP_URL') ? APP_URL : '';
            $cookiePath = $appPath === '' ? '/' : rtrim($appPath, '/') . '/';
            session_set_cookie_params([
                'lifetime' => 0,
                'path' => $cookiePath,
                'secure' => !empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off',
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
            session_start();

            if (isset($_SESSION['last_activity']) && time() - (int) $_SESSION['last_activity'] > 1800) {
                $_SESSION = [];
                session_regenerate_id(true);
            }
            $_SESSION['last_activity'] = time();
        }
    }

    public static function csrfToken(): string
    {
        self::startSession();
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    public static function verifyCsrf(): bool
    {
        self::startSession();
        return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST'
            && isset($_SESSION['csrf_token'], $_POST['csrf_token'])
            && is_string($_SESSION['csrf_token'])
            && is_string($_POST['csrf_token'])
            && hash_equals($_SESSION['csrf_token'], $_POST['csrf_token']);
    }

    public static function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public static function formatContent(string $value): string
    {
        // Linkify original text, then escape each displayed segment separately.
        // Linkifying already-escaped HTML would double-encode "&" in URL queries.
        preg_match_all('~https?://[^\s<>]+~iu', $value, $matches, PREG_OFFSET_CAPTURE);
        $result = '';
        $cursor = 0;
        foreach ($matches[0] as [$candidate, $offset]) {
            $url = rtrim($candidate, ".,!?;:)]}\"'");
            if ($url === '') {
                continue;
            }
            $result .= self::escape(substr($value, $cursor, $offset - $cursor));
            $safe = self::escape($url);
            $result .= '<a href="' . $safe . '" target="_blank" rel="noopener noreferrer">' . $safe . '</a>';
            $cursor = $offset + strlen($url);
        }
        return nl2br($result . self::escape(substr($value, $cursor)));
    }

    public static function redirect(string $path): never
    {
        header('Location: ' . Url::route($path));
        exit;
    }
}

