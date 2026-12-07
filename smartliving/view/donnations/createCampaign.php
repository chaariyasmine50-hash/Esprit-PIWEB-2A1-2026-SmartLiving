<?php
require_once __DIR__ . '/../../controller/AuthController.php';
require_once __DIR__ . '/../../controller/donnations/CampaignController.php';

$currentUser = AuthController::requireAdmin();

// Contrôle de saisie PHP (Internal to createCampaign.php)
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title     = trim($_POST['title'] ?? '');
    $desc      = trim($_POST['description'] ?? '');
    $badge     = trim($_POST['category_badge'] ?? '');
    $target    = (float)($_POST['target_amount'] ?? 0);
    $collected = (float)($_POST['collected_amount'] ?? 0);
    $start     = $_POST['start_date'] ?? '';
    $end       = $_POST['end_date'] ?? '';
    $status    = $_POST['status'] ?? 'Active';

    $errors = [];
    if ($title === '' || mb_strlen($title) < 5 || !preg_match('/[\p{L}]{2,}/u', $title)) {
        $errors[] = "Campaign Title must contain letters and be at least 5 characters.";
    }
    if ($badge === '' || mb_strlen($badge) < 3 || !preg_match('/^[\p{L}\s\-\'\.]+$/u', $badge)) {
        $errors[] = "Category Badge must contain only letters and spaces (min 3 characters).";
    }
    if ($desc === '' || mb_strlen($desc) < 10 || !preg_match('/[\p{L}]{3,}/u', $desc)) {
        $errors[] = "Description must be at least 10 characters with letters.";
    }
    if ($target <= 0) {
        $errors[] = "Target Amount must be strictly greater than 0 TND.";
    }
    if ($collected < 0) {
        $errors[] = "Collected Amount cannot be negative.";
    }
    if ($start === '' || $end === '' || strtotime($end) < strtotime($start)) {
        $errors[] = "End Date must be greater than or equal to Start Date.";
    }

    if (empty($errors)) {
        $campaignC = new CampaignController();
        $campaignC->addCampaign(new Campaign(null, $title, $desc, $target, $collected, $start, $end, $status, $badge));
        AuthController::flash("Green crowdfunding campaign launched.");
        header("Location: listCampaigns.php");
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
    <title>Create Campaign — EcoPulse Smart City</title>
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
                    <a href="listCampaigns.php">Campaigns</a> <span>/</span> <span>Create</span>
                </div>
                <h1><i class="fa-solid fa-rocket"></i> Launch Green Campaign</h1>
                <p>Create a new eco-sustainability crowdfunding initiative for citizens to back.</p>
            </div>
            <a href="listCampaigns.php" class="btn btn-outline" style="background:rgba(255,255,255,0.95);z-index:1;">
                <i class="fa-solid fa-arrow-left"></i> Back to Campaigns
            </a>
        </section>

        <div class="crud-subnav">
            <a href="listCampaigns.php" class="subnav-pill"><i class="fa-solid fa-seedling"></i> Campaigns List</a>
            <a href="createCampaign.php" class="subnav-pill active"><i class="fa-solid fa-rocket"></i> Create Campaign</a>
            <a href="listDonations.php" class="subnav-pill"><i class="fa-solid fa-receipt"></i> Donations Ledger</a>
            <a href="createDonation.php" class="subnav-pill"><i class="fa-solid fa-hand-holding-heart"></i> Donate Now</a>
        </div>

        <div class="glass-card form-card-centered">
            <div class="card-header">
                <div class="card-title"><i class="fa-solid fa-seedling"></i> Campaign Details</div>
            </div>
            <?php if ($error): ?>
                <div class="alert-box alert-error"><i class="fa-solid fa-triangle-exclamation"></i><span><?= htmlspecialchars($error) ?></span></div>
            <?php endif; ?>
            <form id="formCreateCampaign" method="POST" novalidate>
                <div class="form-group">
                    <label>Campaign Title (min 5 chars with letters)</label>
                    <input type="text" name="title" id="title" class="form-control" value="<?= htmlspecialchars($_POST['title'] ?? '') ?>">
                    <div class="field-error-msg" id="err_title"></div>
                </div>
                <div class="form-grid">
                    <div class="form-group">
                        <label>Category Badge (Letters only)</label>
                        <input type="text" name="category_badge" id="category_badge" class="form-control" value="<?= htmlspecialchars($_POST['category_badge'] ?? 'Clean Energy') ?>">
                        <div class="field-error-msg" id="err_badge"></div>
                    </div>
                    <div class="form-group">
                        <label>Status</label>
                        <select name="status" class="form-control">
                            <option value="Active">Active</option>
                            <option value="Completed">Completed</option>
                            <option value="Paused">Paused</option>
                        </select>
                    </div>
                </div>
                <div class="form-grid">
                    <div class="form-group">
                        <label>Target Amount (TND > 0)</label>
                        <input type="number" step="0.01" name="target_amount" id="target_amount" class="form-control" value="<?= htmlspecialchars($_POST['target_amount'] ?? '25000') ?>">
                        <div class="field-error-msg" id="err_target"></div>
                    </div>
                    <div class="form-group">
                        <label>Collected Amount (TND >= 0)</label>
                        <input type="number" step="0.01" name="collected_amount" id="collected_amount" class="form-control" value="<?= htmlspecialchars($_POST['collected_amount'] ?? '0') ?>">
                        <div class="field-error-msg" id="err_collected"></div>
                    </div>
                </div>
                <div class="form-grid">
                    <div class="form-group">
                        <label>Start Date</label>
                        <input type="date" name="start_date" id="start_date" class="form-control" value="<?= htmlspecialchars($_POST['start_date'] ?? '2026-01-01') ?>">
                    </div>
                    <div class="form-group">
                        <label>End Date (>= Start Date)</label>
                        <input type="date" name="end_date" id="end_date" class="form-control" value="<?= htmlspecialchars($_POST['end_date'] ?? '2026-12-31') ?>">
                        <div class="field-error-msg" id="err_dates"></div>
                    </div>
                </div>
                <div class="form-group">
                    <label>Description (min 10 chars)</label>
                    <textarea name="description" id="description" class="form-control" rows="3"><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
                    <div class="field-error-msg" id="err_description"></div>
                </div>
                <div style="display:flex;gap:0.75rem;">
                    <button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk"></i> Save Campaign</button>
                    <a href="listCampaigns.php" class="btn btn-outline">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>
<script src="../assets/js/smartcity.js"></script>
<script>
document.getElementById('formCreateCampaign').addEventListener('submit', function(e) {
    let valid = true;
    const hasLetters = /[\p{L}]{2,}/u;
    const alphaOnly = /^[\p{L}\s\-\'\.]+$/u;
    const title = document.getElementById('title');
    const badge = document.getElementById('category_badge');
    const target = document.getElementById('target_amount');
    const collected = document.getElementById('collected_amount');
    const start = document.getElementById('start_date');
    const end = document.getElementById('end_date');
    const desc = document.getElementById('description');
    document.querySelectorAll('.field-error-msg').forEach(el => el.textContent = '');

    if (title.value.trim().length < 5 || !hasLetters.test(title.value.trim())) {
        document.getElementById('err_title').textContent = 'Campaign Title must contain letters and be at least 5 characters.';
        title.classList.add('is-invalid'); valid = false;
    } else { title.classList.remove('is-invalid'); }

    if (badge.value.trim().length < 3 || !alphaOnly.test(badge.value.trim())) {
        document.getElementById('err_badge').textContent = 'Category Badge must contain only letters and spaces.';
        badge.classList.add('is-invalid'); valid = false;
    } else { badge.classList.remove('is-invalid'); }

    if (isNaN(parseFloat(target.value)) || parseFloat(target.value) <= 0) {
        document.getElementById('err_target').textContent = 'Target Amount must be > 0 TND.';
        target.classList.add('is-invalid'); valid = false;
    } else { target.classList.remove('is-invalid'); }

    if (isNaN(parseFloat(collected.value)) || parseFloat(collected.value) < 0) {
        document.getElementById('err_collected').textContent = 'Collected Amount cannot be negative.';
        collected.classList.add('is-invalid'); valid = false;
    } else { collected.classList.remove('is-invalid'); }

    if (!start.value || !end.value || new Date(end.value) < new Date(start.value)) {
        document.getElementById('err_dates').textContent = 'End Date must be >= Start Date.';
        end.classList.add('is-invalid'); valid = false;
    } else { end.classList.remove('is-invalid'); }

    if (desc.value.trim().length < 10 || !hasLetters.test(desc.value.trim())) {
        document.getElementById('err_description').textContent = 'Description must be at least 10 characters with letters.';
        desc.classList.add('is-invalid'); valid = false;
    } else { desc.classList.remove('is-invalid'); }

    if (!valid) e.preventDefault();
});
</script>
</body>
</html>
