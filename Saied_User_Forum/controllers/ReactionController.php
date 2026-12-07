<?php
declare(strict_types=1);

namespace Controllers;

use Config\Database;
use Core\Auth;
use Core\Security;
use Models\Achievement;
use Models\Notification;
use Models\Reaction;
use Models\User;
use RuntimeException;

final class ReactionController
{
    public function toggle(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['error' => 'POST is required.']);
            return;
        }
        if (!Auth::check()) {
            http_response_code(401);
            echo json_encode(['error' => 'Please sign in to react.']);
            return;
        }
        $user = Auth::user();
        if ((new User())->isBanned((int) $user['id'])) {
            http_response_code(403);
            echo json_encode(['error' => 'Your account is currently banned.']);
            return;
        }
        if (!Security::verifyCsrf()) {
            http_response_code(419);
            echo json_encode(['error' => 'Your session token has expired. Refresh the page and try again.']);
            return;
        }

        try {
            $result = (new Reaction())->toggle(
                (string) ($_POST['target_type'] ?? ''),
                (int) ($_POST['target_id'] ?? 0),
                (int) $user['id'],
                (string) ($_POST['reaction'] ?? '')
            );
            if ($result['reaction'] !== null) {
                (new Notification())->createReaction(
                    (string) $_POST['target_type'],
                    (int) $_POST['target_id'],
                    (int) $user['id'],
                    (string) $result['reaction']
                );
                (new Achievement())->refreshForUser((int) $user['id']);
            }
            echo json_encode($result, JSON_THROW_ON_ERROR);
        } catch (\InvalidArgumentException $exception) {
            http_response_code(422);
            echo json_encode(['error' => $exception->getMessage()]);
        } catch (RuntimeException $exception) {
            http_response_code(404);
            echo json_encode(['error' => $exception->getMessage()]);
        }
    }
}
