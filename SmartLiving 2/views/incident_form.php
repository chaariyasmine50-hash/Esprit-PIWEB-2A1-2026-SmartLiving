<?php
require_once __DIR__ . '/partials/helpers.php';
ob_start();
$isEdit = $editIncident instanceof Incident;
$titleValue = is_string($old['title'] ?? null) ? $old['title'] : ($isEdit ? $editIncident->getTitle() : '');
$descriptionValue = is_string($old['description'] ?? null) ? $old['description'] : ($isEdit ? ($editIncident->getDescription() ?? '') : '');
$locationValue = is_string($old['location'] ?? null) ? $old['location'] : ($isEdit ? ($editIncident->getLocation() ?? '') : '');
$categoryValue = is_string($old['category_id'] ?? null)
    ? $old['category_id']
    : ($isEdit && $editIncident->getCategoryId() !== null ? (string) $editIncident->getCategoryId() : '');
$latitudeValue = is_string($old['latitude'] ?? null) ? $old['latitude'] : ($isEdit && $editIncident->getLatitude() !== null ? (string) $editIncident->getLatitude() : '');
$longitudeValue = is_string($old['longitude'] ?? null) ? $old['longitude'] : ($isEdit && $editIncident->getLongitude() !== null ? (string) $editIncident->getLongitude() : '');
$actionUrl = $isEdit
    ? 'index.php?action=incident_edit&amp;id=' . $editIncident->getId()
    : 'index.php?action=incident_create';
?>
<section class="page-head"><div class="container">
    <p class="crumbs">Urban Reporting / <?= $isEdit ? 'Edit incident' : 'New incident' ?></p>
    <h1><?= $isEdit ? 'Update your report' : 'Report a city issue' ?></h1>
    <p>Provide a clear description and location so the municipality can respond.</p>
</div></section>

<section class="block"><div class="container incident-form-wrap">
    <?php $alertErrors = $errors ?? []; require __DIR__ . '/partials/alerts.php'; ?>
    <?php if (!empty($duplicateWarning)): ?>
        <div class="hint duplicate-warning" role="alert">
            <strong>A similar open report may already exist.</strong>
            <p>Your report has not been sent. Review the details you entered. If this is a different problem, confirm below to submit it anyway. No details about other citizens' reports are shown.</p>
            <?php if (!empty($duplicatePhotoWasSelected)): ?>
                <p>Please select your optional photo again; uploaded files are not retained during this review.</p>
            <?php endif; ?>
        </div>
    <?php endif; ?>
    <div class="card">
        <h3>Incident details</h3>
        <p class="sub">Your report is submitted for review. You cannot set its status or priority.</p>
        <form method="POST" action="<?= $actionUrl ?>" enctype="multipart/form-data" novalidate data-validate>
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <div class="field">
                <label for="incident-title">Title</label>
                <input id="incident-title" name="title" value="<?= e($titleValue) ?>"
                       minlength="5" maxlength="150" required data-rules="required|min:5|max:150">
                <small class="err"></small>
            </div>
            <div class="field">
                <label for="incident-description">Description</label>
                <textarea id="incident-description" name="description" rows="6" minlength="20"
                          required data-rules="required|min:20"><?= e($descriptionValue) ?></textarea>
                <small class="err"></small>
            </div>
            <div class="form-row">
                <div class="field">
                    <label for="incident-category">Category</label>
                    <select id="incident-category" name="category_id" required data-rules="required">
                        <option value="">Choose an active category</option>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?= $category->getId() ?>" <?= $categoryValue === (string) $category->getId() ? 'selected' : '' ?>>
                                <?= e($category->getName()) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <small class="err"></small>
                </div>
                <div class="field">
                    <label for="incident-location">Location / address</label>
                    <input id="incident-location" name="location" value="<?= e($locationValue) ?>"
                           maxlength="255" required data-rules="required|max:255"
                           placeholder="Sousse, Tunisia">
                    <small class="err"></small>
                </div>
            </div>
            <div class="form-row">
                <div class="field">
                    <label for="incident-latitude">Latitude <span class="muted">(optional)</span></label>
                    <input id="incident-latitude" name="latitude" value="<?= e($latitudeValue) ?>"
                           type="number" step="any" min="-90" max="90" data-rules="latitude">
                    <small class="err"></small>
                </div>
                <div class="field">
                    <label for="incident-longitude">Longitude <span class="muted">(optional)</span></label>
                    <input id="incident-longitude" name="longitude" value="<?= e($longitudeValue) ?>"
                           type="number" step="any" min="-180" max="180" data-rules="longitude">
                    <small class="err"></small>
                </div>
            </div>
            <div class="field">
                <label for="incident-photo">Photo <span class="muted">(optional, JPG/PNG/WEBP, up to 3 MB)</span></label>
                <input id="incident-photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp"
                       data-rules="image">
                <small class="err"></small>
                <?php if ($isEdit && $editIncident->getPhoto()): ?>
                    <p class="help">Current photo: <a href="index.php?action=incident_photo&amp;id=<?= $editIncident->getId() ?>" target="_blank" rel="noopener">View securely</a>. Leave empty to keep it.</p>
                <?php endif; ?>
            </div>
            <?php if (!$categories): ?>
                <div class="hint">There are no active categories available. Please contact an administrator before submitting.</div>
            <?php endif; ?>
            <div class="form-actions">
                <?php if (empty($duplicateWarning)): ?>
                    <button type="submit" class="btn btn-primary" <?= !$categories ? 'disabled' : '' ?>>
                        <?= icon('check', 18) ?> <?= $isEdit ? 'Save changes' : 'Submit incident' ?>
                    </button>
                <?php elseif (!$isEdit): ?>
                    <button type="submit" name="confirm_duplicate" value="1" class="btn btn-primary" <?= !$categories ? 'disabled' : '' ?>>
                        <?= icon('check', 18) ?> Submit anyway
                    </button>
                <?php endif; ?>
                <a href="<?= $isEdit ? 'index.php?action=incident_show&amp;id=' . $editIncident->getId() : 'index.php?action=incidents' ?>"
                   class="btn btn-light">Cancel</a>
            </div>
        </form>
    </div>
</div></section>
<?php
$content = ob_get_clean();
$title = $isEdit ? 'Edit incident' : 'Report an incident';
$activePage = 'incidents';
require __DIR__ . '/layout.php';
