<?php
/**
 * Frontoffice: active incident categories for signed-in users.
 * Expects: $categories (IncidentCategory[]), $flash.
 */
require_once __DIR__ . '/partials/helpers.php';
ob_start();
?>
<div class="urban-reporting-page urban-reporting-front ur-category-directory">
    <section class="page-head ur-page-hero">
            <div class="container">
                <p class="crumbs"><?= i18n_text('Home / Urban reporting / Categories') ?></p>
                <h1><?= i18n_text('Incident categories') ?></h1>
                <p><?= i18n_text('Browse the active categories available for reporting city issues.') ?></p>
            </div>
    </section>

    <section class="block">
            <div class="container">
                <?php $alertErrors = []; require __DIR__ . '/partials/alerts.php'; ?>

                <?php if ($categories): ?>
                    <div class="ur-category-grid">
                        <?php $categoryIndex = 0; foreach ($categories as $category): $categoryIndex++; ?>
                            <article class="ur-category-card">
                                <div class="ur-category-card-top">
                                    <span class="tag t-teal"><?= icon('tag', 15) ?> <?= i18n_text('Urban reporting') ?></span>
                                    <span class="ur-category-number"><?= e(str_pad((string) $categoryIndex, 2, '0', STR_PAD_LEFT)) ?></span>
                                </div>
                                <span class="ur-category-icon" aria-hidden="true"><?= icon('pin', 22) ?></span>
                                <h2><?= e($category->getName()) ?></h2>
                                <?php if ($category->getDescription() !== null && $category->getDescription() !== ''): ?>
                                    <p><?= e($category->getDescription()) ?></p>
                                <?php else: ?>
                                    <p><?= i18n_text('Report an issue related to this category.') ?></p>
                                <?php endif; ?>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="ur-empty-state">
                        <span class="ur-empty-icon" aria-hidden="true"><?= icon('tag', 30) ?></span>
                        <h3><?= i18n_text('No active categories are available') ?></h3>
                        <p><?= i18n_text('Please check again later.') ?></p>
                    </div>
                <?php endif; ?>

                <p class="ur-category-back">
                    <a class="btn btn-outline" href="index.php?action=dashboard"><?= i18n_text('Back to my space') ?></a>
                </p>
            </div>
    </section>
</div>
<?php
$content = ob_get_clean();
$title = 'Incident categories - Smart Living';
$activePage = 'categories';
require __DIR__ . '/layout.php';
