<?php use Core\Url; use Core\I18n; $locale = I18n::locale(); ?>
<footer class="footer">
  <div class="shell footer-grid">
    <div>
      <a class="brand brand-light" href="<?= Url::route('forum/index') ?>"><span class="brand-mark"><img src="<?= APP_URL ?>/public/img/smartliving-logo.svg" alt=""></span><span>Smart <strong>Living</strong></span></a>
      <p><?= I18n::text('A community platform for smarter, greener, and more connected cities.', $locale) ?></p>
    </div>
    <div><strong><?= I18n::text('Explore', $locale) ?></strong><a href="<?= Url::route('forum/index') ?>"><?= I18n::text('Discussions', $locale) ?></a><a href="<?= Url::route('forum/create') ?>"><?= I18n::text('Start a topic', $locale) ?></a></div>
  </div>
  <div class="shell footer-bottom">&copy; <?= date('Y') ?> Smart Living</div>
</footer>
<script src="<?= APP_URL ?>/public/js/main.js"></script>
<script src="<?= APP_URL ?>/public/js/validation.js"></script>
<script src="<?= APP_URL ?>/public/js/user-module.js"></script>
<script src="<?= APP_URL ?>/public/js/share.js" defer></script>
</body>
</html>

