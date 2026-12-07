<?php
require_once __DIR__ . '/../../controller/AuthController.php';
require_once __DIR__ . '/../../controller/forum/PostController.php';

$currentUser = AuthController::requireLogin();
$isAdmin     = AuthController::isAdmin();

if (isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $postC = new PostController();
    $existing = $postC->getPostById($id);
    if ($existing && ($isAdmin || (int)$existing['user_id'] === (int)$currentUser['id'])) {
        $postC->deletePost($id);
        AuthController::flash("Post #$id deleted.");
    } else {
        AuthController::flash("Access denied or post not found.", 'error');
    }
}
header("Location: listPosts.php");
exit;
?>
