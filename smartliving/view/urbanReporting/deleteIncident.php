<?php
require_once __DIR__ . '/../../controller/AuthController.php';
require_once __DIR__ . '/../../controller/urbanReporting/IncidentController.php';

$currentUser = AuthController::requireLogin();
$isAdmin     = AuthController::isAdmin();

if (isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $incidentC = new IncidentController();
    $existing = $incidentC->getIncidentById($id);
    if ($existing && ($isAdmin || (int)$existing['user_id'] === (int)$currentUser['id'])) {
        $incidentC->deleteIncident($id);
        AuthController::flash("Incident #$id deleted.");
    } else {
        AuthController::flash("Access denied or incident not found.", 'error');
    }
}
header("Location: listIncidents.php");
exit;
?>
