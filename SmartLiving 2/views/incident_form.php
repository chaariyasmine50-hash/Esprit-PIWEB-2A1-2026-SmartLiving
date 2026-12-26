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
<div class="urban-reporting-page urban-reporting-front">
     <section class="page-head ur-page-hero">
         <div class="container">
             <p class="crumbs"><?= i18n_text('Urban Reporting /') ?> <?= i18n_text($isEdit ? 'Edit incident' : 'New incident') ?></p>
             <h1><?= i18n_text($isEdit ? 'Update your report' : 'Report a city issue') ?></h1>
             <p><?= i18n_text('Provide a clear description and location so the municipality can respond.') ?></p>
         </div>
     </section>

     <section class="block ur-form-page">
         <div class="container incident-form-wrap">
             <?php $alertErrors = $errors ?? []; require __DIR__ . '/partials/alerts.php'; ?>
             <?php if (!empty($duplicateWarning)): ?>
                 <div class="hint duplicate-warning" role="alert">
                     <strong><?= i18n_text('A similar open report may already exist.') ?></strong>
                     <p><?= i18n_text("Your report has not been sent. Review the details you entered. If this is a different problem, confirm below to submit it anyway. No details about other citizens' reports are shown.") ?></p>
                     <?php if (!empty($duplicatePhotoWasSelected)): ?>
                         <p><?= i18n_text('Please select your optional photo again; uploaded files are not retained during this review.') ?></p>
                     <?php endif; ?>
                 </div>
             <?php endif; ?>

             <div class="ur-form-shell">
                 <ol class="ur-form-progress" aria-hidden="true">
                     <li class="is-current"><span>01</span><b><?= e(i18n_translate('Incident details')) ?></b></li>
                     <li><span>02</span><b><?= e(i18n_translate('Pin the incident location')) ?></b></li>
                     <li><span>03</span><b><?= e(i18n_translate('Photo')) ?></b></li>
                 </ol>

                 <form method="POST" action="<?= $actionUrl ?>" enctype="multipart/form-data" novalidate data-validate>
                     <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

                     <section class="ur-form-stage">
                         <header class="ur-form-stage-heading">
                             <span class="ur-stage-number" aria-hidden="true">01</span>
                             <div>
                                 <h2><?= i18n_text('Incident details') ?></h2>
                                 <p><?= i18n_text('Your report is submitted for review. You cannot set its status or priority.') ?></p>
                             </div>
                         </header>
                         <div class="ur-form-fields">
                             <div class="field">
                                 <label for="incident-title"><?= i18n_text('Title') ?></label>
                                 <input id="incident-title" name="title" value="<?= e($titleValue) ?>"
                                        minlength="5" maxlength="150" required data-rules="required|min:5|max:150">
                                 <small class="err"></small>
                             </div>
                             <div class="field">
                                 <label for="incident-description"><?= i18n_text('Description') ?></label>
                                 <textarea id="incident-description" name="description" rows="6" minlength="20"
                                           required data-rules="required|min:20"><?= e($descriptionValue) ?></textarea>
                                 <small class="err"></small>
                             </div>
                             <div class="field">
                                 <label for="incident-category"><?= i18n_text('Category') ?></label>
                                 <select id="incident-category" name="category_id" required data-rules="required">
                                     <option value="" data-i18n-key="Choose an active category"><?= e(i18n_translate('Choose an active category')) ?></option>
                                     <?php foreach ($categories as $category): ?>
                                         <option value="<?= $category->getId() ?>" <?= $categoryValue === (string) $category->getId() ? 'selected' : '' ?>>
                                             <?= e($category->getName()) ?>
                                         </option>
                                     <?php endforeach; ?>
                                 </select>
                                 <small class="err"></small>
                             </div>
                         </div>
                     </section>

                     <section class="ur-form-stage ur-form-location-stage">
                         <header class="ur-form-stage-heading">
                             <span class="ur-stage-number" aria-hidden="true">02</span>
                             <div>
                                 <h2 id="incident-map-heading"><?= i18n_text('Pin the incident location') ?></h2>
                                 <p><?= i18n_text('Click the map or drag the marker. Keep the written address above as a helpful description.') ?></p>
                             </div>
                         </header>
                         <div class="field">
                             <label for="incident-location"><?= i18n_text('Location / address') ?></label>
                             <input id="incident-location" name="location" value="<?= e($locationValue) ?>"
                                    maxlength="255" required data-rules="required|max:255"
                                    placeholder="<?= e(i18n_translate('Sousse, Tunisia')) ?>"
                                    data-i18n-placeholder="Sousse, Tunisia">
                             <small class="err"></small>
                         </div>
                         <div class="incident-map-picker" aria-labelledby="incident-map-heading">
                             <div class="incident-map-heading">
                                 <p class="incident-map-note"><?= i18n_text('Map tiles and address lookup are provided by OpenStreetMap. When you select a point, its coordinates are sent to Nominatim to find an address. The result is approximate; keep or edit the written address as needed.') ?></p>
                                 <button class="btn btn-outline btn-sm" type="button" id="use-current-location">
                                     <?= i18n_text('Use my current location') ?>
                                 </button>
                             </div>
                             <div id="incident-location-map" class="incident-location-map"
                                  data-lat="<?= e($latitudeValue) ?>" data-lng="<?= e($longitudeValue) ?>"
                                  role="region" aria-label="<?= e(i18n_translate('Choose the incident location on the map')) ?>"
                                  data-i18n-aria-label="Choose the incident location on the map"></div>
                             <p id="incident-map-selection" class="incident-map-selection" aria-live="polite">
                                 <?= i18n_text('Select a point on the map to set the coordinates.') ?>
                             </p>
                             <p id="incident-map-status" class="incident-map-status" role="status" aria-live="polite"></p>
                             <p id="incident-map-tile-status" class="incident-map-status" role="status" aria-live="polite"></p>
                         </div>
                         <div class="form-row ur-coordinate-fields">
                             <div class="field">
                                 <label for="incident-latitude"><?= i18n_text('Latitude') ?> <span class="muted"><?= i18n_text('(optional)') ?></span></label>
                                 <input id="incident-latitude" name="latitude" value="<?= e($latitudeValue) ?>"
                                        type="number" step="any" min="-90" max="90" data-rules="latitude">
                                 <small class="err"></small>
                             </div>
                             <div class="field">
                                 <label for="incident-longitude"><?= i18n_text('Longitude') ?> <span class="muted"><?= i18n_text('(optional)') ?></span></label>
                                 <input id="incident-longitude" name="longitude" value="<?= e($longitudeValue) ?>"
                                        type="number" step="any" min="-180" max="180" data-rules="longitude">
                                 <small class="err"></small>
                             </div>
                         </div>
                     </section>

                     <section class="ur-form-stage ur-form-photo-stage">
                         <header class="ur-form-stage-heading">
                             <span class="ur-stage-number" aria-hidden="true">03</span>
                             <div><h2><?= i18n_text('Photo') ?></h2></div>
                         </header>
                         <div class="field">
                             <label for="incident-photo"><?= i18n_text('Photo') ?> <span class="muted"><?= i18n_text('(optional, JPG/PNG/WEBP, up to 3 MB)') ?></span></label>
                             <input id="incident-photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp"
                                    data-rules="image">
                             <small class="err"></small>
                             <?php if ($isEdit && $editIncident->getPhoto()): ?>
                                 <p class="help"><?= i18n_text('Current photo:') ?> <a href="index.php?action=incident_photo&amp;id=<?= $editIncident->getId() ?>" target="_blank" rel="noopener"><?= i18n_text('View securely') ?></a>. <?= i18n_text('Leave empty to keep it.') ?></p>
                             <?php endif; ?>
                         </div>
                     </section>

                     <?php if (!$categories): ?>
                         <div class="hint"><?= i18n_text('There are no active categories available. Please contact an administrator before submitting.') ?></div>
                     <?php endif; ?>
                     <div class="form-actions ur-form-actions">
                         <?php if (empty($duplicateWarning)): ?>
                             <button type="submit" class="btn btn-primary" <?= !$categories ? 'disabled' : '' ?>>
                                 <?= icon('check', 18) ?> <?= i18n_text($isEdit ? 'Save changes' : 'Submit incident') ?>
                             </button>
                         <?php elseif (!$isEdit): ?>
                             <button type="submit" name="confirm_duplicate" value="1" class="btn btn-primary" <?= !$categories ? 'disabled' : '' ?>>
                                 <?= icon('check', 18) ?> <?= i18n_text('Submit anyway') ?>
                             </button>
                         <?php endif; ?>
                         <a href="<?= $isEdit ? 'index.php?action=incident_show&amp;id=' . $editIncident->getId() : 'index.php?action=incidents' ?>"
                            class="btn btn-light"><?= i18n_text('Cancel') ?></a>
                     </div>
                 </form>
             </div>
         </div>
     </section>
 </div>
<?php
$content = ob_get_clean();
$title = $isEdit ? 'Edit incident' : 'Report an incident';
$activePage = 'incidents';
$includeIncidentMap = true;
require __DIR__ . '/layout.php';
