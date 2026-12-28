<?php
/**
 * KTV RUSH — Shared Header (HTML head + navigation)
 * Expects: $PAGE_TITLE, optional $BODY_CLASS
 * All URLs are absolute from the web root (app installed at docroot).
 */

declare(strict_types=1);

require_once __DIR__ . '/csrf.php';

$PAGE_TITLE = $PAGE_TITLE ?? APP_NAME;
$BODY_CLASS = $BODY_CLASS ?? '';

$user = current_user();
$flashes = flash_messages();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($PAGE_TITLE) ?> · <?= e(APP_NAME) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Press+Start+2P&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(ASSET_URL) ?>/css/style.css">
</head>
<body class="<?= e($BODY_CLASS) ?>">
<header class="site-header">
  <nav class="nav container">
    <a class="nav-logo" href="<?= e(PUBLIC_URL) ?>/index.php">KTV<span>RUSH</span></a>
    <button class="nav-toggle" type="button" aria-label="Toggle navigation" aria-expanded="false">Menu</button>
    <div class="nav-links">
      <a href="<?= e(PUBLIC_URL) ?>/index.php">Rooms</a>
      <a href="<?= e(PUBLIC_URL) ?>/availability.php">Availability</a>
      <?php if ($user): ?>
        <?php if ($user['role_code'] === ROLE_CLIENT): ?>
          <a href="<?= e(PUBLIC_URL) ?>/my-bookings.php">My Bookings</a>
        <?php elseif ($user['role_code'] === ROLE_STAFF): ?>
          <a href="<?= e(STAFF_URL) ?>/index.php">Staff</a>
        <?php elseif ($user['role_code'] === ROLE_ADMIN): ?>
          <a href="<?= e(MANAGER_URL) ?>/index.php">Manager</a>
        <?php endif; ?>
        <span class="nav-user"><?= e($user['full_name']) ?> (<?= e($user['role_name']) ?>)</span>
        <a href="<?= e(PUBLIC_URL) ?>/logout.php">Logout</a>
      <?php else: ?>
        <a href="<?= e(PUBLIC_URL) ?>/login.php">Login</a>
        <a href="<?= e(PUBLIC_URL) ?>/register.php" class="btn btn-small">Sign Up</a>
      <?php endif; ?>
    </div>
  </nav>
</header>

<?php if ($flashes): ?>
<div class="container flash-area">
  <?php foreach ($flashes as $f): ?>
    <div class="flash flash-<?= e($f['type']) ?>"><?= e($f['message']) ?></div>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<main class="container main-content">
