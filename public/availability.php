<?php
/**
 * KTV RUSH — Availability Checker
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/booking_functions.php';

start_secure_session();

$PAGE_TITLE = 'Check Availability';

$date   = (string)($_GET['date'] ?? date('Y-m-d'));
$time   = (string)($_GET['time'] ?? '19:00');
$hours  = (float)($_GET['hours'] ?? 2);

$errors = [];
$rooms = [];

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['check'])) {
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        $errors[] = 'Invalid date.';
    } elseif (!preg_match('/^\d{2}:\d{2}$/', $time)) {
        $errors[] = 'Invalid start time.';
    } elseif ($hours < (float)(setting('min_booking_hours') ?? 1) || $hours > (float)(setting('max_booking_hours') ?? 12)) {
        $errors[] = 'Duration must be between ' . setting('min_booking_hours') . ' and ' . setting('max_booking_hours') . ' hours.';
    } else {
        $startDt = new DateTime("$date $time");
        if ($startDt < new DateTime()) {
            $errors[] = 'Cannot check availability for a time in the past.';
        } else {
            $rooms = find_available_rooms($date, $time, $hours);
        }
    }
}

// Get all categories for display
$categories = db_all('SELECT * FROM room_categories WHERE is_active = 1 ORDER BY hourly_rate');

require dirname(__DIR__) . '/includes/header.php';
?>

<h1>Check Room Availability</h1>

<div class="panel">
  <form method="get" action="">
    <input type="hidden" name="check" value="1">
    <div class="form-row">
      <div class="form-group">
        <label for="date">Date</label>
        <input type="date" id="date" name="date" value="<?= e($date) ?>" min="<?= date('Y-m-d') ?>" required>
      </div>
      <div class="form-group">
        <label for="time">Start Time</label>
        <input type="time" id="time" name="time" value="<?= e($time) ?>" required>
      </div>
      <div class="form-group">
        <label for="hours">Duration (hours)</label>
        <input type="number" id="hours" name="hours" value="<?= e($hours) ?>" min="<?= e(setting('min_booking_hours') ?? 1) ?>" max="<?= e(setting('max_booking_hours') ?? 12) ?>" step="0.5" required>
      </div>
      <div class="form-group" style="align-self: end;">
        <button type="submit" class="btn btn-primary">Check Availability</button>
      </div>
    </div>
  </form>
</div>

<?php foreach ($errors as $err): ?>
  <div class="flash flash-error"><?= e($err) ?></div>
<?php endforeach; ?>

<?php if (isset($_GET['check']) && !$errors): ?>
  <h2 class="mt-3">Available Rooms (<?= count($rooms) ?>)</h2>
  <?php if (!$rooms): ?>
    <div class="panel">
      <p>No rooms are available for <?= e(fmt_datetime("$date $time")) ?> for <?= e($hours) ?> hour(s).
      Try a different time or date.</p>
    </div>
  <?php else: ?>
    <div class="room-grid">
      <?php foreach ($rooms as $room): ?>
        <article class="room-card">
          <span class="room-code"><?= e($room['code']) ?></span>
          <h3><?= e($room['name']) ?></h3>
          <p class="small text-muted"><?= e($room['category_name']) ?> · Capacity <?= e($room['capacity']) ?></p>
          <div class="room-rate"><?= money($room['hourly_rate']) ?> / hour</div>
          <p class="small">Est. total: <strong><?= money($room['hourly_rate'] * $hours) ?></strong></p>
          <a href="<?= e(PUBLIC_URL) ?>/reserve.php?room=<?= (int)$room['id'] ?>&date=<?= e($date) ?>&time=<?= e($time) ?>&hours=<?= e($hours) ?>" class="btn btn-primary btn-block">Reserve</a>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
<?php endif; ?>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
