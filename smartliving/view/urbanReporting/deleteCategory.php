<?php
require_once __DIR__ . '/../../controller/AuthController.php';
require_once __DIR__ . '/../../controller/urbanReporting/IncidentCategoryController.php';

AuthController::requireAdmin();

if (isset($_GET['id'])) {
    $catC = new IncidentCategoryController();
    $catC->deleteCategory((int)$_GET['id']);
    AuthController::flash("Incident category #" . (int)$_GET['id'] . " deleted.");
}
header("Location: listCategories.php");
exit;
?>
