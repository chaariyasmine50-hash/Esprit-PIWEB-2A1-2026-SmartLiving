<?php
require_once __DIR__ . '/../../controller/AuthController.php';
require_once __DIR__ . '/../../controller/urbanReporting/IncidentController.php';
require_once __DIR__ . '/../../controller/urbanReporting/IncidentCategoryController.php';

$currentUser = AuthController::requireLogin();
$isAdmin     = AuthController::isAdmin();
$incidentC   = new IncidentController();
$catC        = new IncidentCategoryController();
$categories  = $catC->listCategories();

$id = isset($_GET['id']) ? (int)$_GET['id'] : (int)($_POST['id'] ?? 0);
$existing = $incidentC->getIncidentById($id);

if (!$existing || (!$isAdmin && (int)$existing['user_id'] !== (int)$currentUser['id'])) {
    AuthController::flash("Incident not found or access denied.", 'error');
    header("Location: listIncidents.php");
    exit;
}

// Contrôle de saisie PHP (Internal to updateIncident.php)
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title    = trim($_POST['title'] ?? '');
    $desc     = trim($_POST['description'] ?? '');
    $location = trim($_POST['location'] ?? '');
    $catId    = (int)($_POST['category_id'] ?? 0);
    $priority = $_POST['priority'] ?? 'Normal';
    $status   = $isAdmin ? ($_POST['status'] ?? $existing['status']) : $existing['status'];

    $errors = [];
    if ($title === '' || mb_strlen($title) < 5 || !preg_match('/[\p{L}]{2,}/u', $title)) {
        $errors[] = "Incident Title must contain letters and be at least 5 characters.";
    }
    if ($location === '' || mb_strlen($location) < 4 || !preg_match('/[\p{L}]{2,}/u', $location)) {
        $errors[] = "Location must contain letters and be at least 4 characters.";
    }
    if ($desc === '' || mb_strlen($desc) < 10 || !preg_match('/[\p{L}]{3,}/u', $desc)) {
        $errors[] = "Description must be at least 10 characters with meaningful text.";
    }
    if (!$catC->getCategoryById($catId)) {
        $errors[] = "Please select a valid Category.";
    }

    if (empty($errors)) {
        $inc = new Incident($id, $title, $desc, $location, (float)$existing['latitude'], (float)$existing['longitude'], $status, $priority, $catId, (int)$existing['user_id']);
        $incidentC->updateIncident($inc, $id);
        AuthController::flash("Incident #$id updated.");
        header("Location: listIncidents.php");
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
    <title>Update Incident #<?= $id ?> — EcoPulse Smart City</title>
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
                    <span>/</span> <a href="listIncidents.php">Incidents</a> <span>/</span> <span>Edit #<?= $id ?></span>
                </div>
                <h1><i class="fa-solid fa-pen-to-square"></i> Edit Incident #<?= $id ?></h1>
                <p>Update incident information, category, or workflow status.</p>
            </div>
            <a href="listIncidents.php" class="btn btn-outline" style="background:rgba(255,255,255,0.95);z-index:1;">
                <i class="fa-solid fa-arrow-left"></i> Back to Incidents
            </a>
        </section>

        <div class="glass-card form-card-centered">
            <div class="card-header">
                <div class="card-title"><i class="fa-solid fa-pen"></i> Incident #<?= $id ?> Details</div>
            </div>
            <?php if ($error): ?>
                <div class="alert-box alert-error"><i class="fa-solid fa-triangle-exclamation"></i><span><?= htmlspecialchars($error) ?></span></div>
            <?php endif; ?>
            <form id="formUpdateIncident" method="POST" novalidate>
                <input type="hidden" name="id" value="<?= $id ?>">
                <div class="form-group">
                    <label>Incident Title</label>
                    <input type="text" name="title" id="title" class="form-control" value="<?= htmlspecialchars($_POST['title'] ?? $existing['title']) ?>">
                    <div class="field-error-msg" id="err_title"></div>
                </div>
                <div class="form-grid">
                    <div class="form-group">
                        <label>Category</label>
                        <select name="category_id" class="form-control">
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= (int)$cat['id'] ?>" <?= (int)($_POST['category_id'] ?? $existing['category_id']) === (int)$cat['id'] ? 'selected' : '' ?>><?= htmlspecialchars($cat['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Location</label>
                        <input type="text" name="location" id="location" class="form-control" value="<?= htmlspecialchars($_POST['location'] ?? $existing['location']) ?>">
                        <div class="field-error-msg" id="err_location"></div>
                    </div>
                </div>
                <div class="form-grid">
                    <div class="form-group">
                        <label>Priority</label>
                        <select name="priority" class="form-control">
                            <?php foreach (['Low', 'Normal', 'High', 'Urgent'] as $p): ?>
                                <option value="<?= $p ?>" <?= ($_POST['priority'] ?? $existing['priority']) === $p ? 'selected' : '' ?>><?= $p ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php if ($isAdmin): ?>
                    <div class="form-group">
                        <label>Status</label>
                        <select name="status" class="form-control">
                            <?php foreach (['Pending', 'In Progress', 'Resolved', 'Rejected'] as $s): ?>
                                <option value="<?= $s ?>" <?= ($_POST['status'] ?? $existing['status']) === $s ? 'selected' : '' ?>><?= $s ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php endif; ?>
                </div>
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" id="description" class="form-control" rows="3"><?= htmlspecialchars($_POST['description'] ?? $existing['description']) ?></textarea>
                    <div class="field-error-msg" id="err_description"></div>
                </div>
                <div style="display:flex;gap:0.75rem;">
                    <button type="submit" class="btn btn-primary"><i class="fa-solid fa-check"></i> Update Incident</button>
                    <a href="listIncidents.php" class="btn btn-outline">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>
<script src="../assets/js/smartcity.js"></script>
<script>
document.getElementById('formUpdateIncident').addEventListener('submit', function(e) {
    let valid = true;
    const hasLetters = /[\p{L}]{2,}/u;
    const title = document.getElementById('title');
    const location = document.getElementById('location');
    const desc = document.getElementById('description');
    document.querySelectorAll('.field-error-msg').forEach(el => el.textContent = '');

    if (title.value.trim().length < 5 || !hasLetters.test(title.value.trim())) {
        document.getElementById('err_title').textContent = 'Title must contain letters and be at least 5 characters.';
        title.classList.add('is-invalid'); valid = false;
    } else { title.classList.remove('is-invalid'); }

    if (location.value.trim().length < 4 || !hasLetters.test(location.value.trim())) {
        document.getElementById('err_location').textContent = 'Location must contain letters and be at least 4 characters.';
        location.classList.add('is-invalid'); valid = false;
    } else { location.classList.remove('is-invalid'); }

    if (desc.value.trim().length < 10 || !hasLetters.test(desc.value.trim())) {
        document.getElementById('err_description').textContent = 'Description must be at least 10 characters with letters.';
        desc.classList.add('is-invalid'); valid = false;
    } else { desc.classList.remove('is-invalid'); }

    if (!valid) e.preventDefault();
});
</script>
</body>
</html>
