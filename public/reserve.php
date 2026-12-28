<?php
/**
 * KTV RUSH — Room Reservation
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/csrf.php';
require_once dirname(__DIR__) . '/includes/booking_functions.php';

start_secure_session();

$PAGE_TITLE = 'Reserve a Room';
$errors = [];

// --- Gather booking parameters -------------------------------------------
$roomId  = (int)($_GET['room'] ?? $_POST['room_id'] ?? 0);
$date    = (string)($_GET['date'] ?? $_POST['date'] ?? '');
$time    = (string)($_GET['time'] ?? $_POST['start_time'] ?? '');
$hours   = (float)($_GET['hours'] ?? $_POST['hours'] ?? 0);
$guests  = (int)($_POST['guests'] ?? 2);
$notes   = trim((string)($_POST['notes'] ?? ''));

if ($roomId <= 0 || $date === '' || $time === '' || $hours <= 0) {
    flash('error', 'Missing booking details. Please start from the room listing.');
    redirect(PUBLIC_URL . '/index.php');
}

// --- Load room & category -------------------------------------------------
$room = db_row(
    'SELECT r.*, rc.name AS category_name, rc.hourly_rate, rc.capacity, rc.min_hours, rc.id AS cat_id
     FROM rooms r JOIN room_categories rc ON rc.id = r.category_id
     WHERE r.id = ? AND r.is_active = 1',
    [$roomId]
);
if (!$room) {
    flash('error', 'Room not found.');
    redirect(PUBLIC_URL . '/index.php');
}

$startDt = new DateTime("$date $time");
$endDt   = (clone $startDt)->modify('+' . (int)round($hours * 60) . ' minutes');
$startStr = $startDt->format('Y-m-d H:i:s');
$endStr   = $endDt->format('Y-m-d H:i:s');

// --- Validate -------------------------------------------------------------
$minHours = (float)$room['min_hours'];
$maxHours = (float)(setting('max_booking_hours') ?? 12);
$minAdvance = (int)(setting('min_advance_minutes') ?? 30);

if ($hours < $minHours) $errors[] = "Minimum booking for this room is {$minHours} hour(s).";
if ($hours > $maxHours) $errors[] = "Maximum booking is {$maxHours} hours.";
if ($startDt < new DateTime("+{$minAdvance} minutes")) $errors[] = "Bookings require at least {$minAdvance} minutes lead time.";
if ($guests < 1 || $guests > (int)$room['capacity']) $errors[] = "Guest count must be between 1 and {$room['capacity']}.";

$availability = check_room_availability($roomId, $startStr, $endStr);
if (!$availability['available']) {
    $errors = array_merge($errors, $availability['reasons']);
}

// --- Pricing --------------------------------------------------------------
$pricing = calculate_room_charge((int)$room['cat_id'], $hours);

// --- Authentication gate --------------------------------------------------
$user = current_user();
if (!$user && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $returnUrl = PUBLIC_URL . '/reserve.php?' . http_build_query([
        'room' => $roomId, 'date' => $date, 'time' => $time, 'hours' => $hours,
    ]);
    flash('info', 'Please log in or create an account to complete your reservation.');
    redirect(PUBLIC_URL . '/login.php?redirect=' . urlencode($returnUrl));
}

csrf_require();

// --- Handle confirmation --------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm'])) {
    if ($errors) {
        // re-display with errors
    } elseif (!$user) {
        $errors[] = 'Your session has expired. Please log in again.';
    } else {
        // Recheck availability right before insert (race-condition guard)
        $availability = check_room_availability($roomId, $startStr, $endStr);
        if (!$availability['available']) {
            $errors = array_merge($errors, $availability['reasons']);
        } else {
            $pdo = db();
            $pdo->beginTransaction();
            try {
                // Find or create customer profile for this user
                $customer = db_row('SELECT * FROM customer_profiles WHERE user_id = ?', [$user['id']]);
                if (!$customer) {
                    $customerId = db_insert(
                        'INSERT INTO customer_profiles (user_id, full_name, email, phone)
                         VALUES (?, ?, ?, ?)',
                        [$user['id'], $user['full_name'], $user['email'], $user['phone']]
                    );
                } else {
                    $customerId = (int)$customer['id'];
                }

                $reference = next_booking_reference();
                $bookingId = db_insert(
                    'INSERT INTO bookings (reference, customer_id, room_id, category_id, guests,
                                           scheduled_start, scheduled_end, status,
                                           deposit_required, room_charge_estimate, notes, created_by)
                     VALUES (?, ?, ?, ?, ?, ?, ?, \'pending\', ?, ?, ?, ?)',
                    [$reference, $customerId, $roomId, $room['cat_id'], $guests,
                     $startStr, $endStr, $pricing['deposit_required'],
                     $pricing['room_charge'], $notes ?: null, $user['id']]
                );

                db_insert(
                    'INSERT INTO booking_history (booking_id, status, note, changed_by)
                     VALUES (?, \'pending\', ?, ?)',
                    [$bookingId, 'Booking created online.', $user['id']]
                );

                $pdo->commit();
                audit_log('BOOKING_CREATED', 'booking', $reference, "Room {$room['code']}, {$date} {$time}.");

                flash('success', "Reservation {$reference} created! Please present your deposit at the front desk to confirm.");
                redirect(PUBLIC_URL . '/my-bookings.php');
            } catch (Throwable $e) {
                $pdo->rollBack();
                $errors[] = 'Failed to create reservation. Please try again.';
                error_log($e->getMessage());
            }
        }
    }
}

require dirname(__DIR__) . '/includes/header.php';
?>

<h1>Reserve: <?= e($room['name']) ?></h1>

<div class="grid grid-2">
  <div class="panel">
    <h2>Booking Summary</h2>
    <table>
      <tr><th>Room</th><td><?= e($room['code']) ?> — <?= e($room['name']) ?></td></tr>
      <tr><th>Category</th><td><?= e($room['category_name']) ?></td></tr>
      <tr><th>Date</th><td><?= e(fmt_date($startStr)) ?></td></tr>
      <tr><th>Time</th><td><?= e(fmt_time($startStr)) ?> – <?= e(fmt_time($endStr)) ?></td></tr>
      <tr><th>Duration</th><td><?= e($hours) ?> hour(s)</td></tr>
      <tr><th>Hourly Rate</th><td><?= money($room['hourly_rate']) ?></td></tr>
      <tr><th>Room Charge</th><td><strong><?= money($pricing['room_charge']) ?></strong></td></tr>
      <tr><th>Deposit Required</th><td><?= money($pricing['deposit_required']) ?></td></tr>
    </table>
    <p class="small text-muted mt-2">A <?= e(setting('deposit_percent') ?? 30) ?>% deposit (minimum <?= money(setting('min_deposit') ?? 300) ?>) is required to confirm your booking. Pay at the front desk.</p>
  </div>

  <div class="panel">
    <h2>Your Details</h2>
    <?php foreach ($errors as $err): ?>
      <div class="flash flash-error"><?= e($err) ?></div>
    <?php endforeach; ?>

    <?php if ($user): ?>
      <p><strong><?= e($user['full_name']) ?></strong><br><?= e($user['email']) ?><br><?= e($user['phone'] ?? '') ?></p>

      <?php if (!$errors): ?>
        <form method="post" action="">
          <?= csrf_field() ?>
          <input type="hidden" name="room_id" value="<?= $roomId ?>">
          <input type="hidden" name="date" value="<?= e($date) ?>">
          <input type="hidden" name="start_time" value="<?= e($time) ?>">
          <input type="hidden" name="hours" value="<?= e($hours) ?>">
          <div class="form-group">
            <label for="guests">Number of Guests</label>
            <input type="number" id="guests" name="guests" value="<?= $guests ?>" min="1" max="<?= e($room['capacity']) ?>" required>
          </div>
          <div class="form-group">
            <label for="notes">Special Requests (optional)</label>
            <textarea id="notes" name="notes"><?= e($notes) ?></textarea>
          </div>
          <button type="submit" name="confirm" value="1" class="btn btn-primary btn-block">Confirm Reservation</button>
        </form>
      <?php else: ?>
        <a href="<?= e(PUBLIC_URL) ?>/availability.php" class="btn">← Modify Search</a>
      <?php endif; ?>
    <?php else: ?>
      <p>Please log in to complete your reservation.</p>
      <a href="<?= e(PUBLIC_URL) ?>/login.php?redirect=<?= urlencode(PUBLIC_URL . '/reserve.php?room=' . $roomId . '&date=' . $date . '&time=' . $time . '&hours=' . $hours) ?>" class="btn btn-primary">Log In</a>
      <a href="<?= e(PUBLIC_URL) ?>/register.php" class="btn">Register</a>
    <?php endif; ?>
  </div>
</div>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
