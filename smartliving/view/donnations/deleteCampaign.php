<?php
require_once __DIR__ . '/../../controller/AuthController.php';
require_once __DIR__ . '/../../controller/donnations/CampaignController.php';

AuthController::requireAdmin();

if (isset($_GET['id'])) {
    $campaignC = new CampaignController();
    $campaignC->deleteCampaign((int)$_GET['id']);
    AuthController::flash("Campaign #" . (int)$_GET['id'] . " deleted.");
}
header("Location: listCampaigns.php");
exit;
?>
