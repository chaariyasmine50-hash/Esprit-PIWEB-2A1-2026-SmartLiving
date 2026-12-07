<?php
use Core\I18n;
use Core\Security;
require dirname(__DIR__) . '/layouts/front-header.php';
?>
<main class="shell error-page"><span>403</span><h1><?= Security::escape(I18n::text('Access denied', $locale)) ?></h1><p><?= Security::escape(I18n::text('You do not have permission to perform this action.', $locale)) ?></p><a class="btn btn-primary" href="<?= APP_URL ?>/index.php?route=forum/index"><?= Security::escape(I18n::text('Return Home', $locale)) ?></a></main>
<?php require dirname(__DIR__) . '/layouts/front-footer.php'; ?>

