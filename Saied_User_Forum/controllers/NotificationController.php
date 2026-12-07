<?php
declare(strict_types=1);

namespace Controllers;

use Core\Auth;
use Core\Controller;
use Core\Security;
use Models\Notification;

final class NotificationController extends Controller
{
    public function index(): void
    {
        Auth::requireLogin();
        $user = Auth::user();
        $notifications = new Notification();
        $this->view('user/notifications', [
            'notifications' => $notifications->forUser((int) $user['id']),
            'unreadCount' => $notifications->unreadCount((int) $user['id']),
            'user' => $user,
            'csrf' => Security::csrfToken(),
        ]);
    }

    public function read(string $id): void
    {
        Auth::requireLogin();
        if (!Security::verifyCsrf()) {
            http_response_code(419);
            exit('Invalid CSRF token.');
        }
        $user = Auth::user();
        (new Notification())->markRead(
            (int) $user['id'],
            (int) $id,
            (string) ($_POST['source'] ?? '')
        );
        Security::redirect('notification/index');
    }

    public function readAll(): void
    {
        Auth::requireLogin();
        if (!Security::verifyCsrf()) {
            http_response_code(419);
            exit('Invalid CSRF token.');
        }
        (new Notification())->markAllRead((int) Auth::user()['id']);
        Security::redirect('notification/index');
    }
}
