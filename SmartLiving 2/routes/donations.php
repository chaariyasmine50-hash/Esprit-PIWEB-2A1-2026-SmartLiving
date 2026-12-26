<?php
/**
 * routes/donations.php - Module 6 Donations (Campaign 1-* Donation).
 * Included by index.php ("default:"). Returns true if it handled the action.
 */

require_once __DIR__ . '/../controllers/CampaignController.php';
require_once __DIR__ . '/../controllers/DonationController.php';

$campaignController = new CampaignController($authController);
$donationController = new DonationController($authController);

switch ($action) {

    // ======================= FRONT OFFICE =======================
    case 'campaigns':
        AuthController::requireAuth();
        $type      = (string) ($_GET['type'] ?? '');
        $campaigns = $campaignController->search('', $type, true);
        $flash     = AuthController::takeFlash();
        require __DIR__ . '/../views/campaigns.php';
        return true;

    case 'campaign':
    case 'campaign_donate':
        AuthController::requireAuth();
        $campaign = $campaignController->findById((int) ($_GET['id'] ?? 0));
        if (!$campaign) {
            AuthController::flash('error', 'Campaign not found.');
            redirect('campaigns');
        }
        $errors = [];
        $old = [];
        if ($action === 'campaign_donate' && $isPost) {
            [$errors, $points] = $donationController->donate($campaign->getId(), (int) $_SESSION['user_id'], $_POST);
            if (empty($errors)) {
                AuthController::flash('success', 'Thank you for your donation!' . ($points > 0 ? ' +' . $points . ' green points.' : ''));
                redirect('campaign', '&id=' . $campaign->getId());
            }
            $old = $_POST;
        }
        $donations = $donationController->getByCampaign($campaign->getId(), 10);
        $flash     = empty($errors) ? AuthController::takeFlash() : null;
        $csrfToken = $authController->getCsrfToken();
        require __DIR__ . '/../views/campaign.php';
        return true;

    case 'my_donations':
        AuthController::requireAuth();
        $donations = $donationController->getByUser((int) $_SESSION['user_id']);
        $flash     = AuthController::takeFlash();
        require __DIR__ . '/../views/my_donations.php';
        return true;

    // ======================= BACK OFFICE =======================
    case 'admin_campaigns':
        AuthController::requireRole('admin');
        $user      = $authController->findById((int) $_SESSION['user_id']);
        $q         = trim((string) ($_GET['q'] ?? ''));
        $type      = (string) ($_GET['type'] ?? '');
        $campaigns = $campaignController->search($q, $type);
        $stats     = $campaignController->getStats();
        $flash     = AuthController::takeFlash();
        $csrfToken = $authController->getCsrfToken();
        require __DIR__ . '/../views/admin_campaigns.php';
        return true;

    case 'admin_campaign_create':
    case 'admin_campaign_edit':
        AuthController::requireRole('admin');
        $user = $authController->findById((int) $_SESSION['user_id']);
        $editCampaign = null;
        if ($action === 'admin_campaign_edit') {
            $editCampaign = $campaignController->findById((int) ($_GET['id'] ?? 0));
            if (!$editCampaign) {
                AuthController::flash('error', 'Campaign not found.');
                redirect('admin_campaigns');
            }
        }
        $errors = [];
        $old = $editCampaign ? [
            'title' => $editCampaign->getTitle(), 'description' => $editCampaign->getDescription(), 'type' => $editCampaign->getType(),
            'goal_amount' => (string) $editCampaign->getGoalAmount(), 'end_date' => $editCampaign->getEndDate(), 'status' => $editCampaign->getStatus(),
        ] : ['type' => 'money', 'end_date' => date('Y-m-d', strtotime('+30 days'))];
        if ($isPost) {
            $errors = $campaignController->save($_POST, $editCampaign);
            if (empty($errors)) {
                AuthController::flash('success', $editCampaign ? 'The campaign has been updated.' : 'The campaign has been created.');
                redirect('admin_campaigns');
            }
            $old = $_POST;
        }
        $csrfToken = $authController->getCsrfToken();
        require __DIR__ . '/../views/admin_campaign_form.php';
        return true;

    case 'admin_campaign_delete':
        AuthController::requireRole('admin');
        if ($isPost) {
            $errors = $campaignController->delete((int) ($_POST['id'] ?? 0), $_POST);
            AuthController::flash(empty($errors) ? 'success' : 'error', empty($errors) ? 'The campaign has been deleted.' : $errors[0]);
        }
        redirect('admin_campaigns');
        return true;

    case 'admin_campaign_donations':
        AuthController::requireRole('admin');
        $user     = $authController->findById((int) $_SESSION['user_id']);
        $campaign = $campaignController->findById((int) ($_GET['id'] ?? 0));
        if (!$campaign) {
            AuthController::flash('error', 'Campaign not found.');
            redirect('admin_campaigns');
        }
        $donations = $donationController->getByCampaign($campaign->getId());
        require __DIR__ . '/../views/admin_campaign_donations.php';
        return true;
}

return false;
