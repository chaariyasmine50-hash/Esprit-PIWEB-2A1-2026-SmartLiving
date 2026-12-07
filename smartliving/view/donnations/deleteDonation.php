<?php
require_once __DIR__ . '/../../controller/AuthController.php';
require_once __DIR__ . '/../../controller/donnations/DonationController.php';

AuthController::requireAdmin();

if (isset($_GET['id'])) {
    $donationC = new DonationController();
    $donationC->deleteDonation((int)$_GET['id']);
    AuthController::flash("Donation #" . (int)$_GET['id'] . " deleted and campaign total updated.");
}
header("Location: listDonations.php");
exit;
?>
