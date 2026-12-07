<?php
require_once __DIR__ . '/../../controller/AuthController.php';
require_once __DIR__ . '/../../controller/urbanReporting/IncidentCategoryController.php';

$currentUser = AuthController::requireAdmin();
$catC = new IncidentCategoryController();
$id = isset($_GET['id']) ? (int)$_GET['id'] : (int)($_POST['id'] ?? 0);
$existing = $catC->getCategoryById($id);

if (!$existing) {
    AuthController::flash("Category #$id not found.", 'error');
    header("Location: listCategories.php");
    exit;
}

// Contrôle de saisie PHP (Internal to updateCategory.php)
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $desc = trim($_POST['description'] ?? '');
    $icon = trim($_POST['icon'] ?? '');
    $sev  = $_POST['severity_level'] ?? 'Medium';

    $errors = [];
    if ($name === '' || mb_strlen($name) < 3 || !preg_match('/^[\p{L}\s\-\'\.&]+$/u', $name)) {
        $errors[] = "Category Name must contain only letters and spaces (min 3 characters, not empty).";
    }
    if ($desc === '' || mb_strlen($desc) < 10 || !preg_match('/[\p{L}]{3,}/u', $desc)) {
        $errors[] = "Description must be at least 10 characters and contain letters.";
    }
    if (!preg_match('/^fa-[a-z0-9\-]+$/i', $icon)) {
        $errors[] = "Icon must start with 'fa-' (e.g. fa-bolt).";
    }
    if (!in_array($sev, ['Low', 'Medium', 'High', 'Critical'], true)) {
        $errors[] = "Invalid Severity Level.";
    }

    if (empty($errors)) {
        $catC->updateCategory(new IncidentCategory($id, $name, $desc, $icon, $sev), $id);
        AuthController::flash("Incident category #$id updated.");
        header("Location: listCategories.php");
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
    <title>Update Category #<?= $id ?> — EcoPulse Smart City</title>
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
                    <a href="listCategories.php">Categories</a> <span>/</span> <span>Edit #<?= $id ?></span>
                </div>
                <h1><i class="fa-solid fa-pen-to-square"></i> Edit Incident Category #<?= $id ?></h1>
                <p>Modify category name, icon, severity level, or description.</p>
            </div>
            <a href="listCategories.php" class="btn btn-outline" style="background:rgba(255,255,255,0.95);z-index:1;">
                <i class="fa-solid fa-arrow-left"></i> Back to Categories
            </a>
        </section>

        <div class="glass-card form-card-centered">
            <div class="card-header">
                <div class="card-title"><i class="fa-solid fa-pen"></i> Category #<?= $id ?> Details</div>
            </div>
            <?php if ($error): ?>
                <div class="alert-box alert-error"><i class="fa-solid fa-triangle-exclamation"></i><span><?= htmlspecialchars($error) ?></span></div>
            <?php endif; ?>
            <form id="formUpdateCategory" method="POST" novalidate>
                <input type="hidden" name="id" value="<?= $id ?>">
                <div class="form-group">
                    <label>Category Name (Letters only)</label>
                    <input type="text" name="name" id="name" class="form-control" value="<?= htmlspecialchars($_POST['name'] ?? $existing['name']) ?>">
                    <div class="field-error-msg" id="err_name"></div>
                </div>
                <div class="form-grid">
                    <div class="form-group">
                        <label>FontAwesome Icon</label>
                        <input type="text" name="icon" id="icon" class="form-control" value="<?= htmlspecialchars($_POST['icon'] ?? $existing['icon']) ?>">
                        <div class="field-error-msg" id="err_icon"></div>
                    </div>
                    <div class="form-group">
                        <label>Severity Level</label>
                        <select name="severity_level" class="form-control">
                            <?php foreach (['Low', 'Medium', 'High', 'Critical'] as $lvl): ?>
                                <option value="<?= $lvl ?>" <?= ($_POST['severity_level'] ?? $existing['severity_level']) === $lvl ? 'selected' : '' ?>><?= $lvl ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" id="description" class="form-control" rows="3"><?= htmlspecialchars($_POST['description'] ?? $existing['description']) ?></textarea>
                    <div class="field-error-msg" id="err_description"></div>
                </div>
                <div style="display:flex;gap:0.75rem;">
                    <button type="submit" class="btn btn-primary"><i class="fa-solid fa-check"></i> Update Category</button>
                    <a href="listCategories.php" class="btn btn-outline">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>
<script src="../assets/js/smartcity.js"></script>
<script>
document.getElementById('formUpdateCategory').addEventListener('submit', function(e) {
    let valid = true;
    const alphaRegex = /^[\p{L}\s\-\'\.&]+$/u;
    const iconRegex = /^fa-[a-z0-9\-]+$/i;
    const hasLetters = /[\p{L}]{3,}/u;

    const name = document.getElementById('name');
    const icon = document.getElementById('icon');
    const desc = document.getElementById('description');
    document.querySelectorAll('.field-error-msg').forEach(el => el.textContent = '');

    if (name.value.trim().length < 3 || !alphaRegex.test(name.value.trim())) {
        document.getElementById('err_name').textContent = 'Category Name must contain only letters and spaces (min 3 chars).';
        name.classList.add('is-invalid'); valid = false;
    } else { name.classList.remove('is-invalid'); }

    if (!iconRegex.test(icon.value.trim())) {
        document.getElementById('err_icon').textContent = 'Icon must start with "fa-" (e.g. fa-bolt).';
        icon.classList.add('is-invalid'); valid = false;
    } else { icon.classList.remove('is-invalid'); }

    if (desc.value.trim().length < 10 || !hasLetters.test(desc.value.trim())) {
        document.getElementById('err_description').textContent = 'Description must be at least 10 characters with letters.';
        desc.classList.add('is-invalid'); valid = false;
    } else { desc.classList.remove('is-invalid'); }

    if (!valid) e.preventDefault();
});
</script>
</body>
</html>
