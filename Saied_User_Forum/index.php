<?php
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/core/Security.php';
require_once __DIR__ . '/core/Url.php';
require_once __DIR__ . '/core/Auth.php';
require_once __DIR__ . '/core/Validator.php';
require_once __DIR__ . '/core/Controller.php';
require_once __DIR__ . '/core/Router.php';
require_once __DIR__ . '/config/Database.php';

spl_autoload_register(static function (string $class): void {
    $parts = explode('\\', $class);
    $base = __DIR__;
    $namespace = array_shift($parts);
    $map = ['Controllers' => 'controllers', 'Models' => 'models', 'Core' => 'core', 'Config' => 'config'];
    if (isset($map[$namespace])) {
        $file = $base . '/' . $map[$namespace] . '/' . implode('/', $parts) . '.php';
        if (is_file($file)) require $file;
    }
});

\Core\Security::startSession();
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
$route = $_GET['route'] ?? '';
// Buffer HTML so a missing-table exception does not leave half a header on the error page.
ob_start();
try {
    (new \Core\Router())->dispatch($route);
    ob_end_flush();
} catch (\PDOException $exception) {
    ob_end_clean();
    // Keep connection details and SQL out of the response while logging them for administrators.
    http_response_code(503);
    error_log('Smart Living database error: ' . $exception->getMessage());
    header('Content-Type: text/html; charset=utf-8');
    $locale = \Core\I18n::locale();
    $direction = \Core\I18n::direction($locale);
    $title = \Core\Security::escape(\Core\I18n::text('Service temporarily unavailable', $locale));
    $message = \Core\Security::escape(\Core\I18n::text('The database is temporarily unavailable. Please try again later or contact the site administrator.', $locale));
    $migrationNotice = \Core\Security::escape(\Core\I18n::text('No database migrations are run automatically.', $locale));
    echo '<!doctype html><html lang="' . \Core\Security::escape($locale) . '" dir="' . \Core\Security::escape($direction) . '"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>' . $title . '</title>';
    echo '<style>body{font:16px system-ui,sans-serif;background:#f3f7fb;color:#172b45;padding:3rem}main{max-width:640px;margin:3rem auto;padding:2rem;background:white;border-radius:16px;box-shadow:0 8px 30px #152d4518}code{background:#ecf2fa;padding:.15rem .4rem}</style></head><body><main>';
    echo '<h1>' . $title . '</h1><p>' . $message . '</p><p>' . $migrationNotice . '</p></main></body></html>';
}


