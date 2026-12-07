<?php
require_once __DIR__ . '/../../controller/AuthController.php';
require_once __DIR__ . '/../../controller/urbanReporting/IncidentCategoryController.php';

$currentUser = AuthController::requireAdmin();
$catC = new IncidentCategoryController();
$categories = $catC->listCategories();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Incident Categories — List (EcoPulse Smart City)</title>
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
                    <a href="../../index.php?page=admin">Admin Dashboard</a> <span>/</span>
                    <span>Urban Reporting</span> <span>/</span> <span>Categories</span>
                </div>
                <h1><i class="fa-solid fa-layer-group"></i> Incident Categories</h1>
                <p>Manage smart city infrastructure categories used to classify urban reports.</p>
            </div>
            <a href="createCategory.php" class="btn btn-green" style="z-index:1;">
                <i class="fa-solid fa-plus"></i> New Category
            </a>
        </section>

        <div class="crud-subnav">
            <a href="listCategories.php" class="subnav-pill active"><i class="fa-solid fa-layer-group"></i> Categories List</a>
            <a href="createCategory.php" class="subnav-pill"><i class="fa-solid fa-folder-plus"></i> Create Category</a>
            <a href="listIncidents.php" class="subnav-pill"><i class="fa-solid fa-map-location-dot"></i> Incidents List</a>
            <a href="createIncident.php" class="subnav-pill"><i class="fa-solid fa-triangle-exclamation"></i> Report Incident</a>
        </div>

        <div class="full-card">
            <div class="card-header">
                <div class="card-title"><i class="fa-solid fa-layer-group"></i> All Categories (<?= count($categories) ?>)</div>
                <div class="search-input-wrap">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="text" class="form-control" placeholder="Search categories..." data-search-target=".cat-row">
                </div>
            </div>
            <div class="table-responsive">
                <table class="smart-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Category</th>
                            <th>Description</th>
                            <th>Severity</th>
                            <th>Linked Incidents</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($categories as $cat): ?>
                        <tr class="cat-row">
                            <td><strong>#<?= (int)$cat['id'] ?></strong></td>
                            <td>
                                <i class="fa-solid <?= htmlspecialchars($cat['icon']) ?>" style="color:var(--blue-600);margin-right:0.35rem;"></i>
                                <strong><?= htmlspecialchars($cat['name']) ?></strong>
                            </td>
                            <td><?= htmlspecialchars($cat['description']) ?></td>
                            <td><span class="badge badge-<?= htmlspecialchars($cat['severity_level']) ?>"><?= htmlspecialchars($cat['severity_level']) ?></span></td>
                            <td><span class="badge badge-blue"><?= (int)$cat['incidents_count'] ?> incidents</span></td>
                            <td style="display:flex;gap:0.4rem;">
                                <a href="updateCategory.php?id=<?= (int)$cat['id'] ?>" class="btn btn-outline btn-sm"><i class="fa-solid fa-pen"></i> Edit</a>
                                <a href="deleteCategory.php?id=<?= (int)$cat['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete this category and its linked incidents?');"><i class="fa-solid fa-trash"></i> Delete</a>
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
