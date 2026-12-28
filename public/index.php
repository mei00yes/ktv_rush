<?php
/**
 * KTV RUSH — Public Homepage / Room Browser
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/booking_functions.php';

start_secure_session();

$PAGE_TITLE = 'Room Booking';

$rooms = db_all(
    'SELECT r.*, rc.name AS category_name, rc.description AS category_desc,
            rc.capacity, rc.hourly_rate, rc.extension_rate, rc.min_hours
     FROM rooms r
     JOIN room_categories rc ON rc.id = r.category_id
     WHERE r.is_active = 1 AND rc.is_active = 1
     ORDER BY rc.hourly_rate, r.code'
);

// Attach amenities to each room
$amenities = db_all(
    'SELECT ra.room_id, a.name, a.icon
     FROM room_amenities ra JOIN amenities a ON a.id = ra.amenity_id'
);
$roomAmenities = [];
foreach ($amenities as $a) {
    $roomAmenities[$a['room_id']][] = $a['name'];
}

require dirname(__DIR__) . '/includes/header.php';
?>

<section class="hero panel">
  <h1><?= e(setting('business_name') ?? 'KTV RUSH') ?></h1>
  <p class="text-muted"><?= e(setting('business_address') ?? '') ?></p>
  <p>Private karaoke rooms for every occasion. Browse available rooms, check real-time availability, and reserve your session in seconds.</p>
  <div class="btn-row">
    <a href="<?= e(PUBLIC_URL) ?>/availability.php" class="btn btn-primary">Check Availability</a>
    <a href="#rooms" class="btn">Browse Rooms</a>
  </div>
</section>

<section id="rooms">
  <h2>Our Rooms</h2>
  <?php if (!$rooms): ?>
    <div class="panel"><p class="text-muted">No rooms are currently listed. Please check back soon.</p></div>
  <?php else: ?>
    <div class="room-grid">
      <?php foreach ($rooms as $room): ?>
        <article class="room-card">
          <span class="room-code"><?= e($room['code']) ?> · <?= e($room['floor']) ?></span>
          <h3><?= e($room['name']) ?></h3>
          <p class="small text-muted"><?= e($room['category_desc'] ?? '') ?></p>
          <div class="room-meta">
            <span>Capacity: <?= e($room['capacity']) ?></span>
            <span>Min: <?= e($room['min_hours']) ?>h</span>
            <span class="badge badge-<?= $room['status'] === 'available' ? 'ok' : ($room['status'] === 'maintenance' ? 'bad' : 'warn') ?>">
              <?= e(ucfirst($room['status'])) ?>
            </span>
          </div>
          <div class="room-rate"><?= money($room['hourly_rate']) ?> / hour</div>
          <?php if (!empty($roomAmenities[$room['id']])): ?>
            <div class="room-amenities">
              <?php foreach ($roomAmenities[$room['id']] as $amenity): ?>
                <span class="amenity-tag"><?= e($amenity) ?></span>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
          <a href="<?= e(PUBLIC_URL) ?>/reserve.php?room=<?= (int)$room['id'] ?>" class="btn btn-primary btn-block">Reserve This Room</a>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>

<section class="panel mt-3">
  <h2>How It Works</h2>
  <div class="grid grid-3">
    <div>
      <h3>1. Pick a Room</h3>
      <p class="small">Browse our rooms by category, capacity, and hourly rate.</p>
    </div>
    <div>
      <h3>2. Choose a Time</h3>
      <p class="small">Select your date, start time, and duration. We check availability instantly.</p>
    </div>
    <div>
      <h3>3. Confirm & Sing</h3>
      <p class="small">Create an account, confirm your booking, and get your reference number.</p>
    </div>
  </div>
</section>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
