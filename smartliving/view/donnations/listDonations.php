<?php
require_once __DIR__ . '/../../controller/AuthController.php';
require_once __DIR__ . '/../../controller/donnations/DonationController.php';

$currentUser = AuthController::requireLogin();
$isAdmin     = AuthController::isAdmin();
$donationC   = new DonationController();
$donations   = $donationC->listDonations();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Donations Ledger — List (EcoPulse Smart City)</title>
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
                    <span>/</span> <span>Green Donations</span> <span>/</span> <span>Donations Ledger</span>
                </div>
                <h1><i class="fa-solid fa-receipt"></i> Donations Ledger & Donor Wall</h1>
                <p>Every citizen contribution supporting our city's green initiatives.</p>
            </div>
            <a href="createDonation.php" class="btn btn-green" style="z-index:1;">
                <i class="fa-solid fa-hand-holding-heart"></i> Make a Donation
            </a>
        </section>

        <div class="crud-subnav">
            <a href="listCampaigns.php" class="subnav-pill"><i class="fa-solid fa-seedling"></i> Campaigns List</a>
            <?php if ($isAdmin): ?>
                <a href="createCampaign.php" class="subnav-pill"><i class="fa-solid fa-rocket"></i> Create Campaign</a>
            <?php endif; ?>
            <a href="listDonations.php" class="subnav-pill active"><i class="fa-solid fa-receipt"></i> Donations Ledger</a>
            <a href="createDonation.php" class="subnav-pill"><i class="fa-solid fa-hand-holding-heart"></i> Donate Now</a>
        </div>

        <div class="full-card">
            <div class="card-header">
                <div class="card-title"><i class="fa-solid fa-award"></i> All Recorded Donations (<?= count($donations) ?>)</div>
                <div class="search-input-wrap">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="text" class="form-control" placeholder="Search donor or campaign..." data-search-target=".don-row">
                </div>
            </div>
            <div class="table-responsive">
                <table class="smart-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Campaign</th>
                            <th>Donor</th>
                            <th>Amount</th>
                            <th>Payment Method</th>
                            <th>Message</th>
                            <th>Status</th>
                            <?php if ($isAdmin): ?><th>Actions</th><?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($donations as $d): ?>
                        <tr class="don-row">
                            <td><strong>#<?= (int)$d['id'] ?></strong></td>
                            <td><span class="badge badge-blue"><?= htmlspecialchars($d['campaign_title']) ?></span></td>
                            <td><?= (int)$d['is_anonymous'] === 1 ? '<em>Anonymous Citizen</em>' : htmlspecialchars($d['donor_name'] ?? 'Citizen') ?></td>
                            <td><strong style="color:var(--green-700);"><?= number_format((float)$d['amount'], 2) ?> TND</strong></td>
                            <td><?= htmlspecialchars($d['payment_method']) ?></td>
                            <td><?= htmlspecialchars($d['message'] ?? '—') ?></td>
                            <td><span class="badge badge-<?= htmlspecialchars($d['status']) ?>"><?= htmlspecialchars($d['status']) ?></span></td>
                            <?php if ($isAdmin): ?>
                            <td style="display:flex;gap:0.4rem;">
                                <a href="updateDonation.php?id=<?= (int)$d['id'] ?>" class="btn btn-outline btn-sm"><i class="fa-solid fa-pen"></i> Edit</a>
                                <a href="deleteDonation.php?id=<?= (int)$d['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete this donation and adjust campaign total?');"><i class="fa-solid fa-trash"></i></a>
                            </td>
                            <?php endif; ?>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<script src="../assets/js/smartcity.js"></script>
</body>
</html>
