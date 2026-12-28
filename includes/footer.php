<?php
/**
 * KTV RUSH — Shared Footer
 */

declare(strict_types=1);
?>
</main>

<footer class="site-footer">
  <div class="container">
    <p><?= e(APP_NAME) ?> v<?= e(APP_VERSION) ?> — <?= e(setting('business_address') ?? '') ?></p>
    <p>Open daily · <?= e(setting('default_opening_time') ?? '10:00') ?> – <?= e(setting('default_closing_time') ?? '02:00') ?></p>
  </div>
</footer>

<script src="<?= e(ASSET_URL) ?>/js/app.js"></script>
</body>
</html>
