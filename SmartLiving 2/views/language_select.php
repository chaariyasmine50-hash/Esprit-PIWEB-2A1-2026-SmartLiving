<?php
require_once __DIR__ . '/partials/helpers.php';
$languageError = $languageError ?? null;
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Choose your language · Smart Living</title>
    <link rel="icon" href="views/assets/img/logo.svg">
    <link rel="stylesheet" href="views/assets/css/style.css?v=<?= (int) filemtime(__DIR__ . '/assets/css/style.css') ?>">
</head>
<body class="language-select-page">
    <main class="language-select-wrap">
        <section class="language-select-card" aria-labelledby="language-select-title">
            <a href="index.php?action=language" class="brand language-brand">
                <img src="views/assets/img/logo.svg" width="48" height="48" alt="">
                Smart <span>Living</span>
            </a>
            <p class="eyebrow">WELCOME · BIENVENUE · مرحبًا</p>
            <h1 id="language-select-title">Choose your language</h1>
            <p class="language-select-intro">Select the language you want to use on Smart Living.</p>

            <?php if ($languageError !== null): ?>
                <div class="alert alert-error" role="alert"><?= e(i18n_translate($languageError)) ?></div>
            <?php endif; ?>

            <form method="POST" action="index.php?action=set_language" class="language-options">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <button type="submit" name="locale" value="en" class="language-option">
                    <span class="language-native">English</span>
                    <span class="language-description">Continue in English</span>
                    <?= icon('arrow', 20) ?>
                </button>
                <button type="submit" name="locale" value="fr" class="language-option">
                    <span class="language-native">Français</span>
                    <span class="language-description">Continuer en français</span>
                    <?= icon('arrow', 20) ?>
                </button>
                <button type="submit" name="locale" value="ar" class="language-option" lang="ar" dir="rtl">
                    <span class="language-native">العربية</span>
                    <span class="language-description">المتابعة باللغة العربية</span>
                    <?= icon('arrow', 20) ?>
                </button>
            </form>
            <p class="language-select-foot">Your choice is saved for your next visit.</p>
        </section>
    </main>
</body>
</html>
