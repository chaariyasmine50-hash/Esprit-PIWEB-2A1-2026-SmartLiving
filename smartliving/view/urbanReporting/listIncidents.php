<?php
require_once __DIR__ . '/../../controller/AuthController.php';
require_once __DIR__ . '/../../controller/urbanReporting/IncidentController.php';

$currentUser = AuthController::requireLogin();
$isAdmin     = AuthController::isAdmin();
$incidentC   = new IncidentController();
$incidents   = $incidentC->listIncidents();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Urban Incidents — List (EcoPulse Smart City)</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/smartcity.css">
</head>
<body>
<div class="app-wrapper">
    <?php
    $basePrefix = '../../';
    $activeNav  = 'urban';
    include __DIR__ . '/../partials/navbar.php';
    ?>

    <div class="container">
        <section class="crud-page-header">
            <div>
                <div class="breadcrumb-trail">
                    <a href="../../index.php?page=<?= $isAdmin ? 'admin' : 'user' ?>"><?= $isAdmin ? 'Admin Dashboard' : 'Citizen Hub' ?></a>
                    <span>/</span> <span>Urban Reporting</span> <span>/</span> <span>Incidents</span>
                </div>
                <h1><i class="fa-solid fa-map-location-dot"></i> Urban Incidents Registry</h1>
                <p>Track live urban infrastructure reports submitted across city districts.</p>
            </div>
            <a href="createIncident.php" class="btn btn-green" style="z-index:1;">
                <i class="fa-solid fa-plus"></i> Report New Incident
            </a>
        </section>

        <div class="crud-subnav">
            <?php if ($isAdmin): ?>
                <a href="listCategories.php" class="subnav-pill"><i class="fa-solid fa-layer-group"></i> Categories List</a>
                <a href="createCategory.php" class="subnav-pill"><i class="fa-solid fa-folder-plus"></i> Create Category</a>
            <?php endif; ?>
            <a href="listIncidents.php" class="subnav-pill active"><i class="fa-solid fa-map-location-dot"></i> Incidents List</a>
            <a href="createIncident.php" class="subnav-pill"><i class="fa-solid fa-triangle-exclamation"></i> Report Incident</a>
        </div>

        <div class="full-card">
            <div class="card-header">
                <div class="card-title"><i class="fa-solid fa-satellite-dish"></i> All Urban Incidents (<?= count($incidents) ?>)</div>
                <div class="search-input-wrap">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="text" class="form-control" placeholder="Search incidents or zone..." data-search-target=".inc-row">
                </div>
            </div>
            <div class="table-responsive">
                <table class="smart-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Title & Description</th>
                            <th>Category</th>
                            <th>Location</th>
                            <th>Reporter</th>
                            <th>Priority</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($incidents as $inc):
                            $canEdit = $isAdmin || ((int)$inc['user_id'] === (int)$currentUser['id']);
                        ?>
                        <tr class="inc-row">
                            <td><strong>#<?= (int)$inc['id'] ?></strong></td>
                            <td>
                                <strong><?= htmlspecialchars($inc['title']) ?></strong>
                                <div style="font-size:0.78rem;color:var(--slate-500);"><?= htmlspecialchars($inc['description']) ?></div>
                            </td>
                            <td>
                                <span class="badge badge-blue">
                                    <i class="fa-solid <?= htmlspecialchars($inc['category_icon'] ?? 'fa-city') ?>"></i>
                                    <?= htmlspecialchars($inc['category_name']) ?>
                                </span>
                            </td>
                            <td><i class="fa-solid fa-location-dot" style="color:var(--green-600);"></i> <?= htmlspecialchars($inc['location']) ?></td>
                            <td><?= htmlspecialchars($inc['reporter_name'] ?? 'Citizen') ?></td>
                            <td><span class="badge badge-<?= htmlspecialchars($inc['priority']) ?>"><?= htmlspecialchars($inc['priority']) ?></span></td>
                            <td><span class="badge badge-<?= str_replace(' ', '', htmlspecialchars($inc['status'])) ?>"><?= htmlspecialchars($inc['status']) ?></span></td>
                            <td>
                                <?php if ($canEdit): ?>
                                    <div style="display:flex;gap:0.4rem;">
                                        <a href="updateIncident.php?id=<?= (int)$inc['id'] ?>" class="btn btn-outline btn-sm"><i class="fa-solid fa-pen"></i> Edit</a>
                                        <a href="deleteIncident.php?id=<?= (int)$inc['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete this incident?');"><i class="fa-solid fa-trash"></i></a>
                                    </div>
                                <?php else: ?>
                                    <span style="font-size:0.78rem;color:var(--slate-500);">Read-only</span>
                                <?php endif; ?>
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
