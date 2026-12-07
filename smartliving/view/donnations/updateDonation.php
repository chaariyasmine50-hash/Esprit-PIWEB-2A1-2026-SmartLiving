<?php
require_once __DIR__ . '/../../controller/AuthController.php';
require_once __DIR__ . '/../../controller/donnations/DonationController.php';
require_once __DIR__ . '/../../controller/donnations/CampaignController.php';

$currentUser = AuthController::requireAdmin();
$donationC   = new DonationController();
$campaignC   = new CampaignController();
$campaigns   = $campaignC->listCampaigns();

$id = isset($_GET['id']) ? (int)$_GET['id'] : (int)($_POST['id'] ?? 0);
$existing = $donationC->getDonationById($id);

if (!$existing) {
    AuthController::flash("Donation #$id not found.", 'error');
    header("Location: listDonations.php");
    exit;
}

// Contrôle de saisie PHP (Internal to updateDonation.php)
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $campaignId = (int)($_POST['campaign_id'] ?? 0);
    $amount     = (float)($_POST['amount'] ?? 0);
    $method     = $_POST['payment_method'] ?? 'EcoWallet';
    $message    = trim($_POST['message'] ?? '');
    $isAnon     = isset($_POST['is_anonymous']) ? 1 : 0;
    $status     = $_POST['status'] ?? 'Verified';

    $errors = [];
    if (!$campaignC->getCampaignById($campaignId)) {
        $errors[] = "Please select a valid Campaign.";
    }
    if ($amount <= 0 || $amount > 1000000) {
        $errors[] = "Donation Amount must be a positive number (> 0 TND).";
    }
    if ($message !== '' && (mb_strlen($message) < 3 || !preg_match('/[\p{L}]{2,}/u', $message))) {
        $errors[] = "Message must contain letters and be at least 3 characters if provided.";
    }

    if (empty($errors)) {
        $donationC->updateDonation(new Donation($id, $campaignId, (int)$existing['user_id'], $amount, $method, $message, $isAnon, $status), $id);
        AuthController::flash("Donation #$id updated and campaign total synchronized.");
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
    <title>Update Donation #<?= $id ?> — EcoPulse Smart City</title>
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
                    <a href="../../index.php?page=admin">Admin Dashboard</a> <span>/</span>
                    <a href="listDonations.php">Donations</a> <span>/</span> <span>Edit #<?= $id ?></span>
                </div>
                <h1><i class="fa-solid fa-pen-to-square"></i> Edit Donation #<?= $id ?></h1>
                <p>Modify donation details — campaign collected totals are automatically recalculated.</p>
            </div>
            <a href="listDonations.php" class="btn btn-outline" style="background:rgba(255,255,255,0.95);z-index:1;">
                <i class="fa-solid fa-arrow-left"></i> Back to Donations
            </a>
        </section>

        <div class="glass-card form-card-centered">
            <div class="card-header">
                <div class="card-title"><i class="fa-solid fa-pen"></i> Donation #<?= $id ?> Details</div>
            </div>
            <?php if ($error): ?>
                <div class="alert-box alert-error"><i class="fa-solid fa-triangle-exclamation"></i><span><?= htmlspecialchars($error) ?></span></div>
            <?php endif; ?>
            <form id="formUpdateDonation" method="POST" novalidate>
                <input type="hidden" name="id" value="<?= $id ?>">
                <div class="form-group">
                    <label>Campaign</label>
                    <select name="campaign_id" class="form-control">
                        <?php foreach ($campaigns as $camp): ?>
                            <option value="<?= (int)$camp['id'] ?>" <?= (int)($_POST['campaign_id'] ?? $existing['campaign_id']) === (int)$camp['id'] ? 'selected' : '' ?>><?= htmlspecialchars($camp['title']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-grid">
                    <div class="form-group">
                        <label>Amount (TND > 0)</label>
                        <input type="number" step="0.01" name="amount" id="amount" class="form-control" value="<?= htmlspecialchars($_POST['amount'] ?? $existing['amount']) ?>">
                        <div class="field-error-msg" id="err_amount"></div>
                    </div>
                    <div class="form-group">
                        <label>Payment Method</label>
                        <select name="payment_method" class="form-control">
                            <?php foreach (['EcoWallet', 'Credit Card', 'Bank Transfer', 'Crypto Green'] as $pm): ?>
                                <option value="<?= $pm ?>" <?= ($_POST['payment_method'] ?? $existing['payment_method']) === $pm ? 'selected' : '' ?>><?= $pm ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Status</label>
                        <select name="status" class="form-control">
                            <?php foreach (['Verified', 'Pending', 'Refunded'] as $st): ?>
                                <option value="<?= $st ?>" <?= ($_POST['status'] ?? $existing['status']) === $st ? 'selected' : '' ?>><?= $st ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label>Message</label>
                    <input type="text" name="message" id="message" class="form-control" value="<?= htmlspecialchars($_POST['message'] ?? ($existing['message'] ?? '')) ?>">
                    <div class="field-error-msg" id="err_message"></div>
                </div>
                <div class="form-group" style="display:flex;align-items:center;gap:0.5rem;">
                    <input type="checkbox" name="is_anonymous" value="1" id="chkAnonUpd" <?= (int)$existing['is_anonymous'] === 1 ? 'checked' : '' ?>>
                    <label for="chkAnonUpd" style="margin:0;">Anonymous Donation</label>
                </div>
                <div style="display:flex;gap:0.75rem;">
                    <button type="submit" class="btn btn-primary"><i class="fa-solid fa-check"></i> Update Donation</button>
                    <a href="listDonations.php" class="btn btn-outline">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>
<script src="../assets/js/smartcity.js"></script>
<script>
document.getElementById('formUpdateDonation').addEventListener('submit', function(e) {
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
