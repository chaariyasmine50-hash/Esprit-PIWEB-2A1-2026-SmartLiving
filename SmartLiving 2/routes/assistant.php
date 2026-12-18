<?php
/**
 * routes/assistant.php - the Smart assistant (chat). Answers in JSON.
 * POST index.php?action=assistant   message=...&csrf_token=...
 */

require_once __DIR__ . '/../controllers/AssistantController.php';

if ($action !== 'assistant') {
    return false;
}

header('Content-Type: application/json; charset=utf-8');

if (!$isPost) {
    http_response_code(405);
    echo json_encode(['error' => 'POST only']);
    return true;
}
if (!$authController->verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    http_response_code(403);
    echo json_encode(['error' => 'Invalid security token. Please reload the page.']);
    return true;
}

// small protection against flooding: at most 30 questions per minute and per session
$now = time();
$_SESSION['assistant_hits'] = array_values(array_filter($_SESSION['assistant_hits'] ?? [], fn($t) => $t > $now - 60));
if (count($_SESSION['assistant_hits']) >= 30) {
    http_response_code(429);
    echo json_encode(['error' => 'Too many questions. Please wait a minute.']);
    return true;
}
$_SESSION['assistant_hits'][] = $now;

$assistant = new AssistantController();
$userId    = AuthController::isAuthenticated() ? (int) $_SESSION['user_id'] : null;
echo json_encode($assistant->reply((string) ($_POST['message'] ?? ''), $userId, current_lang()), JSON_UNESCAPED_UNICODE);
return true;
