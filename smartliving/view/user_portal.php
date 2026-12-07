<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EcoPulse Smart City — Citizen Portal</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="view/assets/css/smartcity.css">
</head>
<body>
<div class="app-wrapper">
    <?php
    $basePrefix = '';
    $activeNav  = 'user';
    include __DIR__ . '/partials/navbar.php';
    ?>

    <div class="container">
        <!-- Hero Banner -->
        <section class="crud-page-header">
            <div>
                <div class="breadcrumb-trail">
                    <a href="index.php?page=landing">Home</a> <span>/</span> <span>Citizen Interactive Portal</span>
                </div>
                <h1><i class="fa-solid fa-earth-africa"></i> Welcome, <?= htmlspecialchars($currentUser['full_name']) ?></h1>
                <p>Report urban issues, publish ideas in the community forum, and fund green projects using dedicated pages.</p>
            </div>
            <div style="display:flex;gap:0.65rem;flex-wrap:wrap;z-index:1;">
                <a href="view/urbanReporting/createIncident.php" class="btn btn-green">
                    <i class="fa-solid fa-satellite-dish"></i> Report Incident
                </a>
                <a href="view/forum/createPost.php" class="btn btn-outline" style="background:rgba(255,255,255,0.95);">
                    <i class="fa-solid fa-pen-nib"></i> New Forum Post
                </a>
                <a href="view/donnations/createDonation.php" class="btn btn-outline" style="background:rgba(255,255,255,0.95);">
                    <i class="fa-solid fa-heart"></i> Donate
                </a>
            </div>
        </section>

        <!-- Citizen KPI Overview -->
        <section class="kpi-grid">
            <div class="kpi-card">
                <div class="kpi-info">
                    <span>Active Urban Reports</span>
                    <h3 class="counter-value" data-target="<?= count($incidents) ?>">0</h3>
                </div>
                <div class="kpi-icon"><i class="fa-solid fa-map-pin"></i></div>
            </div>
            <div class="kpi-card">
                <div class="kpi-info">
                    <span>Forum Discussions</span>
                    <h3 class="counter-value" data-target="<?= count($posts) ?>">0</h3>
                </div>
                <div class="kpi-icon"><i class="fa-solid fa-lightbulb"></i></div>
            </div>
            <div class="kpi-card">
                <div class="kpi-info">
                    <span>Community Replies</span>
                    <h3 class="counter-value" data-target="<?= count($comments) ?>">0</h3>
                </div>
                <div class="kpi-icon"><i class="fa-solid fa-comment-dots"></i></div>
            </div>
            <div class="kpi-card">
                <div class="kpi-info">
                    <span>Green Funds Raised</span>
                    <?php
                    $totalRaisedUser = array_reduce($campaigns, fn($c, $i) => $c + (float)$i['collected_amount'], 0);
                    ?>
                    <h3 class="counter-value" data-target="<?= (int)$totalRaisedUser ?>" data-currency="true">0</h3>
                </div>
                <div class="kpi-icon"><i class="fa-solid fa-hand-holding-dollar"></i></div>
            </div>
        </section>

        <!-- Citizen Quick-Access Module Cards -->
        <section class="module-hub-grid">
            <div class="module-hub-card">
                <div>
                    <div class="feature-icon" style="width:48px;height:48px;font-size:1.2rem;"><i class="fa-solid fa-satellite-dish"></i></div>
                    <h3 style="color:var(--blue-900);margin-bottom:0.35rem;">Urban Reporting</h3>
                    <p style="font-size:0.86rem;color:var(--slate-700);">Browse live municipal reports, submit new street/IoT issues, or edit your own reports.</p>
                </div>
                <div class="module-hub-actions">
                    <a href="view/urbanReporting/listIncidents.php" class="btn btn-blue btn-sm"><i class="fa-solid fa-list"></i> Browse Reports</a>
                    <a href="view/urbanReporting/createIncident.php" class="btn btn-green btn-sm"><i class="fa-solid fa-plus"></i> New Report</a>
                </div>
            </div>

            <div class="module-hub-card">
                <div>
                    <div class="feature-icon" style="width:48px;height:48px;font-size:1.2rem;"><i class="fa-solid fa-comments"></i></div>
                    <h3 style="color:var(--blue-900);margin-bottom:0.35rem;">Community Forum</h3>
                    <p style="font-size:0.86rem;color:var(--slate-700);">Share green proposals, reply to neighbors, and upvote the best Smart City ideas.</p>
                </div>
                <div class="module-hub-actions">
                    <a href="view/forum/listPosts.php" class="btn btn-blue btn-sm"><i class="fa-solid fa-newspaper"></i> Browse Posts</a>
                    <a href="view/forum/createPost.php" class="btn btn-primary btn-sm"><i class="fa-solid fa-plus"></i> New Post</a>
                    <a href="view/forum/listComments.php" class="btn btn-outline btn-sm"><i class="fa-solid fa-comment-dots"></i> Comments</a>
                </div>
            </div>

            <div class="module-hub-card">
                <div>
                    <div class="feature-icon" style="width:48px;height:48px;font-size:1.2rem;"><i class="fa-solid fa-hand-holding-heart"></i></div>
                    <h3 style="color:var(--blue-900);margin-bottom:0.35rem;">Green Donations</h3>
                    <p style="font-size:0.86rem;color:var(--slate-700);">Explore active crowdfunding campaigns and contribute transparently to sustainable projects.</p>
                </div>
                <div class="module-hub-actions">
                    <a href="view/donnations/listCampaigns.php" class="btn btn-blue btn-sm"><i class="fa-solid fa-seedling"></i> Campaigns</a>
                    <a href="view/donnations/createDonation.php" class="btn btn-green btn-sm"><i class="fa-solid fa-heart"></i> Donate Now</a>
                    <a href="view/donnations/listDonations.php" class="btn btn-outline btn-sm"><i class="fa-solid fa-award"></i> Donor Wall</a>
                </div>
            </div>
        </section>

        <!-- Featured Active Campaigns Preview -->
        <div class="full-card">
            <div class="card-header">
                <div class="card-title"><i class="fa-solid fa-seedling"></i> Active Green Campaigns</div>
                <a href="view/donnations/listCampaigns.php" class="btn btn-outline btn-sm">See All Campaigns &rarr;</a>
            </div>
            <div class="cards-grid">
                <?php foreach (array_slice($campaigns, 0, 3) as $camp):
                    $pct = $camp['target_amount'] > 0 ? min(100, round(($camp['collected_amount'] / $camp['target_amount']) * 100, 1)) : 0;
                ?>
                <div class="entity-card">
                    <div>
                        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:0.65rem;">
                            <span class="badge badge-blue"><?= htmlspecialchars($camp['category_badge']) ?></span>
                            <span class="badge badge-<?= htmlspecialchars($camp['status']) ?>"><?= htmlspecialchars($camp['status']) ?></span>
                        </div>
                        <h4 style="color:var(--blue-900);margin-bottom:0.4rem;"><?= htmlspecialchars($camp['title']) ?></h4>
                        <p style="font-size:0.86rem;color:var(--slate-700);margin-bottom:0.9rem;"><?= htmlspecialchars($camp['description']) ?></p>
                    </div>
                    <div>
                        <div style="display:flex;justify-content:space-between;font-size:0.82rem;font-weight:800;">
                            <span style="color:var(--green-700);"><?= number_format((float)$camp['collected_amount'], 0) ?> TND</span>
                            <span style="color:var(--blue-700);"><?= $pct ?>% of <?= number_format((float)$camp['target_amount'], 0) ?> TND</span>
                        </div>
                        <div class="progress-track"><div class="progress-fill" data-progress="<?= $pct ?>"></div></div>
                        <?php if ($camp['status'] === 'Active'): ?>
                        <a href="view/donnations/createDonation.php?campaign_id=<?= (int)$camp['id'] ?>" class="btn btn-green btn-sm" style="margin-top:0.55rem;">
                            <i class="fa-solid fa-heart"></i> Back This Project
                        </a>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<script src="view/assets/js/smartcity.js"></script>
</body>
</html>
