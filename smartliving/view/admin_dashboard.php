<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EcoPulse Smart City — Admin Command Center</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="view/assets/css/smartcity.css">
</head>
<body>
<div class="app-wrapper">
    <?php
    $basePrefix = '';
    $activeNav  = 'admin';
    include __DIR__ . '/partials/navbar.php';
    ?>

    <div class="container">
        <!-- Hero Banner -->
        <section class="crud-page-header">
            <div>
                <div class="breadcrumb-trail">
                    <a href="index.php?page=landing">Home</a> <span>/</span> <span>Admin Command Center</span>
                </div>
                <h1><i class="fa-solid fa-gauge-high"></i> Smart City Municipal Governance Hub</h1>
                <p>Oversee Urban Reporting, Community Forum, Green Donations, and Citizen Accounts from one unified command center.</p>
            </div>
            <div style="display:flex;gap:0.65rem;flex-wrap:wrap;z-index:1;">
                <a href="index.php?page=user" class="btn btn-outline" style="background:rgba(255,255,255,0.95);">
                    <i class="fa-solid fa-eye"></i> Preview Citizen Portal
                </a>
                <a href="view/user/createUser.php" class="btn btn-green">
                    <i class="fa-solid fa-user-plus"></i> New User
                </a>
            </div>
        </section>

        <!-- Animated KPI Row -->
        <section class="kpi-grid">
            <div class="kpi-card">
                <div class="kpi-info">
                    <span>Urban Incidents (<?= count($categories) ?> Categories)</span>
                    <h3 class="counter-value" data-target="<?= count($incidents) ?>">0</h3>
                </div>
                <div class="kpi-icon"><i class="fa-solid fa-triangle-exclamation"></i></div>
            </div>
            <div class="kpi-card">
                <div class="kpi-info">
                    <span>Forum Posts (<?= count($comments) ?> Comments)</span>
                    <h3 class="counter-value" data-target="<?= count($posts) ?>">0</h3>
                </div>
                <div class="kpi-icon"><i class="fa-solid fa-comments"></i></div>
            </div>
            <div class="kpi-card">
                <div class="kpi-info">
                    <span>Green Funds Raised (<?= count($campaigns) ?> Campaigns)</span>
                    <?php
                    $totalFunds = array_reduce($campaigns, fn($carry, $item) => $carry + (float)$item['collected_amount'], 0);
                    ?>
                    <h3 class="counter-value" data-target="<?= (int)$totalFunds ?>" data-currency="true">0</h3>
                </div>
                <div class="kpi-icon"><i class="fa-solid fa-seedling"></i></div>
            </div>
            <div class="kpi-card">
                <div class="kpi-info">
                    <span>Registered Smart Citizens</span>
                    <h3 class="counter-value" data-target="<?= count($users) ?>">0</h3>
                </div>
                <div class="kpi-icon"><i class="fa-solid fa-user-shield"></i></div>
            </div>
        </section>

        <!-- Dedicated CRUD Modules Navigation Grid -->
        <section class="module-hub-grid">
            <!-- Module 1: Urban Reporting -->
            <div class="module-hub-card">
                <div>
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:0.85rem;">
                        <div class="feature-icon" style="width:48px;height:48px;font-size:1.2rem;margin-bottom:0;">
                            <i class="fa-solid fa-map-location-dot"></i>
                        </div>
                        <span class="badge badge-blue">Urban Services</span>
                    </div>
                    <h3 style="color:var(--blue-900);margin-bottom:0.35rem;">Urban Reporting</h3>
                    <p style="font-size:0.86rem;color:var(--slate-700);">
                        Organize infrastructure categories and track citizen incident reports across city districts.
                    </p>
                </div>
                <div class="module-hub-actions">
                    <a href="view/urbanReporting/listCategories.php" class="btn btn-outline btn-sm"><i class="fa-solid fa-layer-group"></i> Categories (<?= count($categories) ?>)</a>
                    <a href="view/urbanReporting/createCategory.php" class="btn btn-green btn-sm"><i class="fa-solid fa-plus"></i> Category</a>
                    <a href="view/urbanReporting/listIncidents.php" class="btn btn-blue btn-sm"><i class="fa-solid fa-list"></i> Incidents (<?= count($incidents) ?>)</a>
                    <a href="view/urbanReporting/createIncident.php" class="btn btn-primary btn-sm"><i class="fa-solid fa-plus"></i> Incident</a>
                </div>
            </div>

            <!-- Module 2: Forum -->
            <div class="module-hub-card">
                <div>
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:0.85rem;">
                        <div class="feature-icon" style="width:48px;height:48px;font-size:1.2rem;margin-bottom:0;">
                            <i class="fa-solid fa-comments"></i>
                        </div>
                        <span class="badge badge-green">Civic Hub</span>
                    </div>
                    <h3 style="color:var(--blue-900);margin-bottom:0.35rem;">Community Forum</h3>
                    <p style="font-size:0.86rem;color:var(--slate-700);">
                        Moderate citizen proposals, pin municipal announcements, and highlight verified solutions.
                    </p>
                </div>
                <div class="module-hub-actions">
                    <a href="view/forum/listPosts.php" class="btn btn-blue btn-sm"><i class="fa-solid fa-newspaper"></i> Posts (<?= count($posts) ?>)</a>
                    <a href="view/forum/createPost.php" class="btn btn-primary btn-sm"><i class="fa-solid fa-plus"></i> Post</a>
                    <a href="view/forum/listComments.php" class="btn btn-outline btn-sm"><i class="fa-solid fa-comment-dots"></i> Comments (<?= count($comments) ?>)</a>
                    <a href="view/forum/createComment.php" class="btn btn-green btn-sm"><i class="fa-solid fa-plus"></i> Comment</a>
                </div>
            </div>

            <!-- Module 3: Green Donations -->
            <div class="module-hub-card">
                <div>
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:0.85rem;">
                        <div class="feature-icon" style="width:48px;height:48px;font-size:1.2rem;margin-bottom:0;">
                            <i class="fa-solid fa-hand-holding-dollar"></i>
                        </div>
                        <span class="badge badge-blue">Sustainability</span>
                    </div>
                    <h3 style="color:var(--blue-900);margin-bottom:0.35rem;">Green Donations</h3>
                    <p style="font-size:0.86rem;color:var(--slate-700);">
                        Launch eco-crowdfunding campaigns and review transparent citizen contributions.
                    </p>
                </div>
                <div class="module-hub-actions">
                    <a href="view/donnations/listCampaigns.php" class="btn btn-blue btn-sm"><i class="fa-solid fa-seedling"></i> Campaigns (<?= count($campaigns) ?>)</a>
                    <a href="view/donnations/createCampaign.php" class="btn btn-primary btn-sm"><i class="fa-solid fa-plus"></i> Campaign</a>
                    <a href="view/donnations/listDonations.php" class="btn btn-outline btn-sm"><i class="fa-solid fa-receipt"></i> Donations (<?= count($donations) ?>)</a>
                    <a href="view/donnations/createDonation.php" class="btn btn-green btn-sm"><i class="fa-solid fa-plus"></i> Donation</a>
                </div>
            </div>

            <!-- Shared Module: Users -->
            <div class="module-hub-card">
                <div>
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:0.85rem;">
                        <div class="feature-icon" style="width:48px;height:48px;font-size:1.2rem;margin-bottom:0;">
                            <i class="fa-solid fa-users-gear"></i>
                        </div>
                        <span class="badge badge-green">Access Control</span>
                    </div>
                    <h3 style="color:var(--blue-900);margin-bottom:0.35rem;">Users & Accounts</h3>
                    <p style="font-size:0.86rem;color:var(--slate-700);">
                        Manage municipal administrators and registered citizen accounts safely.
                    </p>
                </div>
                <div class="module-hub-actions">
                    <a href="view/user/listUsers.php" class="btn btn-blue btn-sm"><i class="fa-solid fa-users"></i> All Users (<?= count($users) ?>)</a>
                    <a href="view/user/createUser.php" class="btn btn-primary btn-sm"><i class="fa-solid fa-user-plus"></i> Create User</a>
                </div>
            </div>
        </section>

        <!-- Recent Activity Overview -->
        <div class="dual-grid">
            <div class="glass-card">
                <div class="card-header">
                    <div class="card-title"><i class="fa-solid fa-triangle-exclamation"></i> Latest Urban Incidents</div>
                    <a href="view/urbanReporting/listIncidents.php" class="btn btn-outline btn-sm">View All &rarr;</a>
                </div>
                <div class="table-responsive">
                    <table class="smart-table">
                        <thead>
                            <tr>
                                <th>Incident</th>
                                <th>Category</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach (array_slice($incidents, 0, 4) as $inc): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($inc['title']) ?></strong></td>
                                <td><span class="badge badge-blue"><?= htmlspecialchars($inc['category_name']) ?></span></td>
                                <td><span class="badge badge-<?= str_replace(' ', '', htmlspecialchars($inc['status'])) ?>"><?= htmlspecialchars($inc['status']) ?></span></td>
                                <td>
                                    <a href="view/urbanReporting/updateIncident.php?id=<?= (int)$inc['id'] ?>" class="btn btn-outline btn-sm"><i class="fa-solid fa-pen"></i></a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="glass-card">
                <div class="card-header">
                    <div class="card-title"><i class="fa-solid fa-id-card-clip"></i> Session & Security Status</div>
                </div>
                <?php
                $adminCount   = count(array_filter($users, fn($u) => $u['role'] === 'admin'));
                $citizenCount = count($users) - $adminCount;
                ?>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:0.8rem;margin-bottom:1rem;">
                    <div style="padding:1rem;border-radius:14px;background:var(--blue-50);text-align:center;">
                        <div style="font-size:1.8rem;font-weight:900;color:var(--blue-700);"><?= $adminCount ?></div>
                        <div style="font-size:0.8rem;font-weight:700;color:var(--slate-500);">ADMINISTRATORS</div>
                    </div>
                    <div style="padding:1rem;border-radius:14px;background:var(--green-50);text-align:center;">
                        <div style="font-size:1.8rem;font-weight:900;color:var(--green-700);"><?= $citizenCount ?></div>
                        <div style="font-size:0.8rem;font-weight:700;color:var(--slate-500);">CITIZENS</div>
                    </div>
                </div>
                <div style="padding:1rem;border-radius:12px;background:var(--slate-100);font-size:0.86rem;color:var(--slate-700);line-height:1.85;">
                    <div><i class="fa-solid fa-user-shield" style="color:var(--blue-600);"></i> Logged in as <strong><?= htmlspecialchars($currentUser['full_name']) ?></strong> (<?= htmlspecialchars($currentUser['email']) ?>)</div>
                    <div><i class="fa-solid fa-clock" style="color:var(--green-600);"></i> Session opened: <strong><?= htmlspecialchars($_SESSION['login_time'] ?? '—') ?></strong></div>
                    <div><i class="fa-solid fa-lock" style="color:var(--blue-600);"></i> Your administrative session is protected with automatic inactivity timeout.</div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="view/assets/js/smartcity.js"></script>
</body>
</html>
