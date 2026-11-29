<?php
/**
 * Frontoffice: active incident categories for signed-in users.
 * Expects: $categories (IncidentCategory[]), $flash.
 */
require_once __DIR__ . '/partials/helpers.php';
ob_start();
?>
<section class="page-head">
    <div class="container">
        <p class="crumbs">Home / Urban reporting / Categories</p>
        <h1>Incident categories</h1>
        <p>Browse the active categories available for reporting city issues.</p>
    </div>
</section>

<section class="block">
    <div class="container">
        <?php $alertErrors = []; require __DIR__ . '/partials/alerts.php'; ?>

        <?php if ($categories): ?>
            <div class="grid-3">
                <?php foreach ($categories as $category): ?>
                    <article class="card">
                        <span class="tag t-teal"><?= icon('tag', 15) ?> Urban reporting</span>
                        <h3 style="margin-top:14px"><?= e($category->getName()) ?></h3>
                        <?php if ($category->getDescription() !== null && $category->getDescription() !== ''): ?>
                            <p class="muted"><?= e($category->getDescription()) ?></p>
                        <?php else: ?>
                            <p class="muted">Report an issue related to this category.</p>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="card center">
                <h3>No active categories are available</h3>
                <p class="muted">Please check again later.</p>
            </div>
        <?php endif; ?>

        <p style="margin-top:24px"><a class="btn btn-outline" href="index.php?action=dashboard">Back to my space</a></p>
    </div>
</section>
<?php
$content = ob_get_clean();
$title = 'Incident categories - Smart Living';
$activePage = 'categories';
require __DIR__ . '/layout.php';
