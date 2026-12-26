<?php
require_once __DIR__ . '/partials/helpers.php';
ob_start();
?>
<div class="urban-reporting-page urban-reporting-admin ur-city-map-dashboard">
<section class="city-map-page">
    <header class="ph ur-admin-heading">
        <div>
            <p class="crumb"><?= i18n_text('Admin / Urban Reporting') ?></p>
            <h1><?= i18n_text('City Incident Map') ?></h1>
            <p><?= i18n_text('Explore reported city incidents by location and priority.') ?></p>
</div>
        <a href="index.php?action=admin_incidents" class="btn btn-light"><?= icon('alert', 17) ?> <?= i18n_text('Incident Management') ?></a>
    </header>

    <section class="panel city-map-panel">
        <div class="ur-city-map-layout">
            <aside class="ur-map-sidebar">
                <form class="filters city-map-filters" method="GET" action="index.php">
                    <input type="hidden" name="action" value="admin_incident_map">
                    <div class="field">
                        <label for="map-category"><?= i18n_text('Category') ?></label>
                        <select id="map-category" name="category_id">
                            <option value="" data-i18n-key="All categories"><?= e(i18n_translate('All categories')) ?></option>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?= $category->getId() ?>"
                                    <?= $filters['category_id'] === (string) $category->getId() ? 'selected' : '' ?>>
                                    <?= e($category->getName()) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="field">
                        <label for="map-priority"><?= i18n_text('Priority') ?></label>
                        <select id="map-priority" name="priority">
                            <option value="" data-i18n-key="All priorities"><?= e(i18n_translate('All priorities')) ?></option>
                            <?php foreach (IncidentController::PRIORITIES as $priority): ?>
                                <?php $priorityKey = i18n_enum_key($priority); ?>
                                <option value="<?= e($priority) ?>" data-i18n-key="<?= e($priorityKey) ?>"
                                    <?= $filters['priority'] === $priority ? 'selected' : '' ?>>
                                    <?= e(i18n_translate($priorityKey)) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="field">
                        <label for="map-status"><?= i18n_text('Status') ?></label>
                        <select id="map-status" name="status">
                            <option value="" data-i18n-key="All statuses"><?= e(i18n_translate('All statuses')) ?></option>
                            <?php foreach (IncidentController::STATUSES as $status): ?>
                                <?php $statusKey = i18n_enum_key($status); ?>
                                <option value="<?= e($status) ?>" data-i18n-key="<?= e($statusKey) ?>"
                                    <?= $filters['status'] === $status ? 'selected' : '' ?>>
                                    <?= e(i18n_translate($statusKey)) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="city-map-filter-actions">
                        <button type="submit" class="btn btn-primary"><?= icon('filter', 16) ?> <?= i18n_text('Filter') ?></button>
                        <a href="index.php?action=admin_incident_map" class="btn btn-light"><?= i18n_text('Clear') ?></a>
                    </div>
                </form>

                <div class="city-map-summary">
                    <h2><?= i18n_text('Incident locations') ?></h2>
                    <span><?= i18n_text('Incidents shown: :count', ['count' => count($mapIncidents)]) ?></span>
                </div>

                <div class="city-map-legend" aria-label="<?= e(i18n_translate('Priority legend')) ?>"
                     data-i18n-aria-label="Priority legend">
                    <strong><?= i18n_text('Priority legend') ?></strong>
                    <span><i class="priority-dot priority-high"></i><?= i18n_enum('HIGH') ?></span>
                    <span><i class="priority-dot priority-medium"></i><?= i18n_enum('MEDIUM') ?></span>
                    <span><i class="priority-dot priority-low"></i><?= i18n_enum('LOW') ?></span>
                    <span><i class="priority-dot priority-unassigned"></i><?= i18n_text('Unassigned') ?></span>
                </div>
            </aside>

            <div class="ur-map-canvas">
                <div id="city-incident-map"
                     class="city-incident-map"
                     data-incidents="<?= e($mapIncidentsJson) ?>"
                     role="region"
                     aria-label="<?= e(i18n_translate('Map of city incidents')) ?>"
                     data-i18n-aria-label="Map of city incidents"></div>
                <p id="city-map-status" class="city-map-status" role="status" aria-live="polite" hidden></p>
                <p id="city-map-empty" class="city-map-empty" <?= $mapIncidents ? 'hidden' : '' ?>
                   data-i18n-key="No incidents with valid coordinates match the selected filters.">
                    <?= i18n_text('No incidents with valid coordinates match the selected filters.') ?>
                </p>
            </div>
        </div>
    </section>
</section>
</div>
<?php
$content = ob_get_clean();
$title = 'City Incident Map';
$activePage = 'incident-map';
$layoutBodyClass = 'admin-city-map admin-urban-reporting';
require __DIR__ . '/layout_admin.php';
