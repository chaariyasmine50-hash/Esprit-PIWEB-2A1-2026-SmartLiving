<?php
/**
 * Shared Coherent Layout Navigation Bar for all Admin / User CRUD Pages
 * Expects: $pageTitle, $activeNav ('admin'|'user'|'urban'|'forum'|'donations'|'users'), $basePrefix ('../../' or '')
 */
$basePrefix = $basePrefix ?? '../../';
$activeNav  = $activeNav ?? '';
$cu         = $currentUser ?? AuthController::currentUser();
$isAdm      = $cu && ($cu['role'] === 'admin');
[$_flMsg, $_flType] = AuthController::pullFlash();
?>
<canvas id="smartcity-canvas"></canvas>

<?php if (!empty($_flMsg)): ?>
<div class="toast-alert <?= $_flType === 'error' ? 'toast-error' : '' ?>">
    <i class="fa-solid <?= $_flType === 'error' ? 'fa-circle-exclamation' : 'fa-circle-check' ?>"></i>
    <span><?= htmlspecialchars($_flMsg) ?></span>
</div>
<?php endif; ?>

<header class="top-navbar">
    <a href="<?= $basePrefix ?>index.php?page=landing" class="brand-logo">
        <div class="brand-icon"><i class="fa-solid fa-city"></i></div>
        <div>
            EcoPulse SmartCity
            <span class="brand-subtitle"><?= $isAdm ? 'Admin Command Center' : 'Citizen Interactive Portal' ?></span>
        </div>
    </a>

    <nav class="nav-links">
        <?php if ($isAdm): ?>
            <a href="<?= $basePrefix ?>index.php?page=admin" class="nav-btn <?= $activeNav === 'admin' ? 'active' : '' ?>">
                <i class="fa-solid fa-gauge-high"></i> Dashboard
            </a>
            <a href="<?= $basePrefix ?>view/urbanReporting/listIncidents.php" class="nav-btn <?= $activeNav === 'urban' ? 'active' : '' ?>">
                <i class="fa-solid fa-map-location-dot"></i> Urban Reporting
            </a>
            <a href="<?= $basePrefix ?>view/forum/listPosts.php" class="nav-btn <?= $activeNav === 'forum' ? 'active' : '' ?>">
                <i class="fa-solid fa-comments"></i> Forum
            </a>
            <a href="<?= $basePrefix ?>view/donnations/listCampaigns.php" class="nav-btn <?= $activeNav === 'donations' ? 'active' : '' ?>">
                <i class="fa-solid fa-hand-holding-dollar"></i> Donations
            </a>
            <a href="<?= $basePrefix ?>view/user/listUsers.php" class="nav-btn <?= $activeNav === 'users' ? 'active' : '' ?>">
                <i class="fa-solid fa-users-gear"></i> Users
            </a>
        <?php else: ?>
            <a href="<?= $basePrefix ?>index.php?page=user" class="nav-btn <?= $activeNav === 'user' ? 'active' : '' ?>">
                <i class="fa-solid fa-house-user"></i> Citizen Hub
            </a>
            <a href="<?= $basePrefix ?>view/urbanReporting/listIncidents.php" class="nav-btn <?= $activeNav === 'urban' ? 'active' : '' ?>">
                <i class="fa-solid fa-satellite-dish"></i> Urban Reports
            </a>
            <a href="<?= $basePrefix ?>view/forum/listPosts.php" class="nav-btn <?= $activeNav === 'forum' ? 'active' : '' ?>">
                <i class="fa-solid fa-comments"></i> Forum
            </a>
            <a href="<?= $basePrefix ?>view/donnations/listCampaigns.php" class="nav-btn <?= $activeNav === 'donations' ? 'active' : '' ?>">
                <i class="fa-solid fa-hand-holding-heart"></i> Donations
            </a>
        <?php endif; ?>
    </nav>

    <div class="role-switcher">
        <?php if ($cu): ?>
            <span class="role-pill <?= $isAdm ? 'admin' : '' ?>">
                <i class="fa-solid <?= $isAdm ? 'fa-shield-halved' : 'fa-user-check' ?>"></i>
                <?= htmlspecialchars($cu['full_name']) ?> (<?= strtoupper(htmlspecialchars($cu['role'])) ?>)
            </span>
            <?php if ($isAdm): ?>
                <a href="<?= $basePrefix ?>index.php?page=user" class="btn btn-green btn-sm" title="Preview Citizen Portal">
                    <i class="fa-solid fa-eye"></i> Citizen View
                </a>
            <?php endif; ?>
            <a href="<?= $basePrefix ?>index.php?action=logout" class="btn btn-outline btn-sm" title="Log Out">
                <i class="fa-solid fa-right-from-bracket"></i>
            </a>
        <?php endif; ?>
    </div>
</header>
