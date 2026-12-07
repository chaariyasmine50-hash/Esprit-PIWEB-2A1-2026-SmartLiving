<?php
require_once __DIR__ . '/../../controller/AuthController.php';
require_once __DIR__ . '/../../controller/donnations/CampaignController.php';

$currentUser = AuthController::requireLogin();
$isAdmin     = AuthController::isAdmin();
$campaignC   = new CampaignController();
$campaigns   = $campaignC->listCampaigns();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Green Campaigns — List (EcoPulse Smart City)</title>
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
                    <span>/</span> <span>Green Donations</span> <span>/</span> <span>Campaigns</span>
                </div>
                <h1><i class="fa-solid fa-seedling"></i> Smart City Green Campaigns</h1>
                <p>Support sustainable community projects and track funding progress in real time.</p>
            </div>
            <div style="display:flex;gap:0.6rem;z-index:1;">
                <?php if ($isAdmin): ?>
                    <a href="createCampaign.php" class="btn btn-green"><i class="fa-solid fa-plus"></i> Launch Campaign</a>
                <?php endif; ?>
                <a href="createDonation.php" class="btn btn-outline" style="background:rgba(255,255,255,0.95);"><i class="fa-solid fa-heart"></i> Make a Donation</a>
            </div>
        </section>

        <div class="crud-subnav">
            <a href="listCampaigns.php" class="subnav-pill active"><i class="fa-solid fa-seedling"></i> Campaigns List</a>
            <?php if ($isAdmin): ?>
                <a href="createCampaign.php" class="subnav-pill"><i class="fa-solid fa-rocket"></i> Create Campaign</a>
            <?php endif; ?>
            <a href="listDonations.php" class="subnav-pill"><i class="fa-solid fa-receipt"></i> Donations Ledger</a>
            <a href="createDonation.php" class="subnav-pill"><i class="fa-solid fa-hand-holding-heart"></i> Donate Now</a>
        </div>

        <div class="full-card">
            <div class="card-header">
                <div class="card-title"><i class="fa-solid fa-chart-line"></i> All Campaigns (<?= count($campaigns) ?>)</div>
                <div class="search-input-wrap">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="text" class="form-control" placeholder="Search campaigns..." data-search-target=".camp-row">
                </div>
            </div>
            <div class="table-responsive">
                <table class="smart-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Campaign & Badge</th>
                            <th>Funding Progress</th>
                            <th>Timeline</th>
                            <th>Donors</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($campaigns as $camp):
                            $pct = $camp['target_amount'] > 0 ? min(100, round(($camp['collected_amount'] / $camp['target_amount']) * 100, 1)) : 0;
                        ?>
                        <tr class="camp-row">
                            <td><strong>#<?= (int)$camp['id'] ?></strong></td>
                            <td>
                                <span class="badge badge-blue"><?= htmlspecialchars($camp['category_badge']) ?></span>
                                <div style="font-weight:800;color:var(--blue-900);margin-top:0.2rem;"><?= htmlspecialchars($camp['title']) ?></div>
                                <div style="font-size:0.78rem;color:var(--slate-500);"><?= htmlspecialchars($camp['description']) ?></div>
                            </td>
                            <td style="min-width:210px;">
                                <div style="display:flex;justify-content:space-between;font-size:0.8rem;font-weight:700;">
                                    <span style="color:var(--green-700);"><?= number_format((float)$camp['collected_amount'], 0) ?> TND</span>
                                    <span style="color:var(--slate-500);">/ <?= number_format((float)$camp['target_amount'], 0) ?> TND (<?= $pct ?>%)</span>
                                </div>
                                <div class="progress-track"><div class="progress-fill" data-progress="<?= $pct ?>"></div></div>
                            </td>
                            <td style="font-size:0.8rem;"><?= htmlspecialchars($camp['start_date']) ?><br>to <?= htmlspecialchars($camp['end_date']) ?></td>
                            <td><span class="badge badge-green"><?= (int)$camp['donors_count'] ?> donations</span></td>
                            <td><span class="badge badge-<?= htmlspecialchars($camp['status']) ?>"><?= htmlspecialchars($camp['status']) ?></span></td>
                            <td>
                                <div style="display:flex;gap:0.4rem;">
                                    <?php if ($camp['status'] === 'Active'): ?>
                                        <a href="createDonation.php?campaign_id=<?= (int)$camp['id'] ?>" class="btn btn-green btn-sm"><i class="fa-solid fa-heart"></i> Donate</a>
                                    <?php endif; ?>
                                    <?php if ($isAdmin): ?>
                                        <a href="updateCampaign.php?id=<?= (int)$camp['id'] ?>" class="btn btn-outline btn-sm"><i class="fa-solid fa-pen"></i> Edit</a>
                                        <a href="deleteCampaign.php?id=<?= (int)$camp['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete this campaign and its donations?');"><i class="fa-solid fa-trash"></i></a>
                                    <?php endif; ?>
                                </div>
                            </td>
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
