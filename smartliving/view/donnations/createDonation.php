<?php
require_once __DIR__ . '/../../controller/AuthController.php';
require_once __DIR__ . '/../../controller/donnations/DonationController.php';
require_once __DIR__ . '/../../controller/donnations/CampaignController.php';

$currentUser   = AuthController::requireLogin();
$isAdmin       = AuthController::isAdmin();
$campaignC     = new CampaignController();
$allCampaigns  = $campaignC->listCampaigns();
$campaigns     = $isAdmin ? $allCampaigns : array_values(array_filter($allCampaigns, fn($c) => $c['status'] === 'Active'));
$preselectedId = (int)($_GET['campaign_id'] ?? $_POST['campaign_id'] ?? 0);

// Contrôle de saisie PHP (Internal to createDonation.php)
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $campaignId = (int)($_POST['campaign_id'] ?? 0);
    $amount     = (float)($_POST['amount'] ?? 0);
    $method     = $_POST['payment_method'] ?? 'EcoWallet';
    $message    = trim($_POST['message'] ?? '');
    $isAnon     = isset($_POST['is_anonymous']) ? 1 : 0;
    $status     = $isAdmin ? ($_POST['status'] ?? 'Verified') : 'Verified';

    $campaign = $campaignC->getCampaignById($campaignId);
    $errors = [];
    if (!$campaign) {
        $errors[] = "Please select a valid Campaign.";
    } elseif (!$isAdmin && $campaign['status'] !== 'Active') {
        $errors[] = "This campaign is not accepting donations right now.";
    }
    if ($amount <= 0 || $amount > 1000000) {
        $errors[] = "Donation Amount must be a positive number between 1 and 1,000,000 TND.";
    }
    if ($message !== '' && (mb_strlen($message) < 3 || !preg_match('/[\p{L}]{2,}/u', $message))) {
        $errors[] = "Message must contain letters and be at least 3 characters if provided.";
    }

    if (empty($errors)) {
        $donationC = new DonationController();
        $donationC->addDonation(new Donation(null, $campaignId, (int)$currentUser['id'], $amount, $method, $message, $isAnon, $status));
        AuthController::flash("Thank you! Green donation of " . number_format($amount, 2) . " TND recorded.");
        header("Location: listDonations.php");
        exit;
    } else {
        $error = implode(' | ', $errors);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Make a Donation — EcoPulse Smart City</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/smartcity.css">
</head>
<body>
<div class="app-wrapper">
    <?php
    $basePrefix = '../../';
    $activeNav  = 'donations';
    include __DIR__ . '/../partials/navbar.php';
    ?>

    <div class="container">
        <section class="crud-page-header">
            <div>
                <div class="breadcrumb-trail">
                    <a href="../../index.php?page=<?= $isAdmin ? 'admin' : 'user' ?>"><?= $isAdmin ? 'Admin Dashboard' : 'Citizen Hub' ?></a>
                    <span>/</span> <a href="listDonations.php">Donations</a> <span>/</span> <span>Donate</span>
                </div>
                <h1><i class="fa-solid fa-hand-holding-heart"></i> Contribute to a Green Campaign</h1>
                <p>Your donation immediately updates the campaign progress bar.</p>
            </div>
            <a href="listDonations.php" class="btn btn-outline" style="background:rgba(255,255,255,0.95);z-index:1;">
                <i class="fa-solid fa-arrow-left"></i> Back to Donations
            </a>
        </section>

        <div class="crud-subnav">
            <a href="listCampaigns.php" class="subnav-pill"><i class="fa-solid fa-seedling"></i> Campaigns List</a>
            <?php if ($isAdmin): ?>
                <a href="createCampaign.php" class="subnav-pill"><i class="fa-solid fa-rocket"></i> Create Campaign</a>
            <?php endif; ?>
            <a href="listDonations.php" class="subnav-pill"><i class="fa-solid fa-receipt"></i> Donations Ledger</a>
            <a href="createDonation.php" class="subnav-pill active"><i class="fa-solid fa-hand-holding-heart"></i> Donate Now</a>
        </div>

        <div class="glass-card form-card-centered">
            <div class="card-header">
                <div class="card-title"><i class="fa-solid fa-heart"></i> Donation Details</div>
            </div>
            <?php if ($error): ?>
                <div class="alert-box alert-error"><i class="fa-solid fa-triangle-exclamation"></i><span><?= htmlspecialchars($error) ?></span></div>
            <?php endif; ?>
            <form id="formCreateDonation" method="POST" novalidate>
                <div class="form-group">
                    <label>Target Campaign</label>
                    <select name="campaign_id" class="form-control">
                        <?php foreach ($campaigns as $camp): ?>
                            <option value="<?= (int)$camp['id'] ?>" <?= $preselectedId === (int)$camp['id'] ? 'selected' : '' ?>>
                                #<?= (int)$camp['id'] ?> — <?= htmlspecialchars($camp['title']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-grid">
                    <div class="form-group">
                        <label>Amount (TND > 0)</label>
                        <input type="number" step="0.01" name="amount" id="amount" class="form-control" value="<?= htmlspecialchars($_POST['amount'] ?? '150') ?>">
                        <div class="field-error-msg" id="err_amount"></div>
                    </div>
                    <div class="form-group">
                        <label>Payment Method</label>
                        <select name="payment_method" class="form-control">
                            <?php foreach (['EcoWallet', 'Credit Card', 'Bank Transfer', 'Crypto Green'] as $pm): ?>
                                <option value="<?= $pm ?>" <?= ($_POST['payment_method'] ?? '') === $pm ? 'selected' : '' ?>><?= $pm ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php if ($isAdmin): ?>
                    <div class="form-group">
                        <label>Status</label>
                        <select name="status" class="form-control">
                            <option value="Verified">Verified</option>
                            <option value="Pending">Pending</option>
                            <option value="Refunded">Refunded</option>
                        </select>
                    </div>
                    <?php endif; ?>
                </div>
                <div class="form-group">
                    <label>Supporter Message (optional, letters required if filled)</label>
                    <input type="text" name="message" id="message" class="form-control" value="<?= htmlspecialchars($_POST['message'] ?? '') ?>">
                    <div class="field-error-msg" id="err_message"></div>
                </div>
                <div class="form-group" style="display:flex;align-items:center;gap:0.5rem;">
                    <input type="checkbox" name="is_anonymous" value="1" id="chkAnon">
                    <label for="chkAnon" style="margin:0;">Show as Anonymous Citizen on Donor Wall</label>
                </div>
                <div style="display:flex;gap:0.75rem;">
                    <button type="submit" class="btn btn-primary"><i class="fa-solid fa-bolt"></i> Complete Donation</button>
                    <a href="listDonations.php" class="btn btn-outline">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>
<script src="../assets/js/smartcity.js"></script>
<script>
document.getElementById('formCreateDonation').addEventListener('submit', function(e) {
    let valid = true;
    const hasLetters = /[\p{L}]{2,}/u;
    const amount = document.getElementById('amount');
    const message = document.getElementById('message');
    document.querySelectorAll('.field-error-msg').forEach(el => el.textContent = '');

    if (isNaN(parseFloat(amount.value)) || parseFloat(amount.value) <= 0) {
        document.getElementById('err_amount').textContent = 'Donation Amount must be > 0 TND.';
        amount.classList.add('is-invalid'); valid = false;
    } else { amount.classList.remove('is-invalid'); }

    if (message.value.trim() !== '' && (message.value.trim().length < 3 || !hasLetters.test(message.value.trim()))) {
        document.getElementById('err_message').textContent = 'Message must contain letters and be at least 3 characters.';
        message.classList.add('is-invalid'); valid = false;
    } else { message.classList.remove('is-invalid'); }

    if (!valid) e.preventDefault();
});
</script>
</body>
</html>
