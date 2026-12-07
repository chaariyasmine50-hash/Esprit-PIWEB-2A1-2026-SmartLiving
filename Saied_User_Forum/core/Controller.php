<?php
declare(strict_types=1);

namespace Core;

abstract class Controller
{
    protected function view(string $view, array $data = []): void
    {
        extract($data);
        $viewFile = dirname(__DIR__) . '/views/' . $view . '.php';
        if (!is_file($viewFile)) {
            http_response_code(404);
            include dirname(__DIR__) . '/views/errors/404.php';
            return;
        }
        require $viewFile;
    }

    protected function flash(string $type, string $message): void
    {
        Security::startSession();
        $_SESSION['flash'] = ['type' => $type, 'message' => I18n::text($message)];
    }
}

