<?php
/**
 * KTV RUSH — Staff Dashboard
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/booking_functions.php';

start_secure_session();

$user = require_role(ROLE_STAFF, ROLE_ADMIN);

$PAGE_TITLE = 'Staff Dashboard';
$today = date('Y-m-d');

$stats = [
    'today_bookings' => (int)db_val('SELECT COUNT(*) FROM bookings WHERE DATE(scheduled_start) = ?', [$today]),
    'pending'        => (int)db_val("SELECT COUNT(*) FROM bookings WHERE status = 'pending'"),
    'confirmed_today'=> (int)db_val("SELECT COUNT(*) FROM bookings WHERE status = 'confirmed' AND DATE(scheduled_start) = ?", [$today]),
    'active_sessions'=> (int)db_val("SELECT COUNT(*) FROM room_sessions WHERE status = 'active'"),
    'occupied_rooms' => (int)db_val("SELECT COUNT(*) FROM rooms WHERE status = 'occupied'"),
    'open_maintenance'=> (int)db_val("SELECT COUNT(*) FROM room_maintenance WHERE status = 'open'"),
];

$todayBookings = db_all(
    "SELECT b.*, r.code AS room_code, cp.full_name AS customer_name
     FROM bookings b
     JOIN rooms r ON r.id = b.room_id
     JOIN customer_profiles cp ON cp.id = b.customer_id
     WHERE DATE(b.scheduled_start) = ?
     ORDER BY b.scheduled_start",
    [$today]
);

$activeSessions = db_all(
    "SELECT rs.*, b.reference, r.code AS room_code, cp.full_name AS customer_name
     FROM room_sessions rs
     JOIN bookings b ON b.id = rs.booking_id
     JOIN rooms r ON r.id = rs.room_id
     JOIN customer_profiles cp ON cp.id = b.customer_id
     WHERE rs.status = 'active'
     ORDER BY rs.started_at"
);

$pendingBookings = db_all(
    "SELECT b.*, r.code AS room_code, cp.full_name AS customer_name
     FROM bookings b
     JOIN rooms r ON r.id = b.room_id
     JOIN customer_profiles cp ON cp.id = b.customer_id
     WHERE b.status = 'pending'
     ORDER BY b.created_at DESC LIMIT 10"
);

require dirname(__DIR__) . '/includes/header.php';
?>

<h1>Staff Dashboard</h1>
<p class="text-muted">Welcome back, <?= e($user['full_name']) ?> · <?= e(date('l, M j, Y')) ?></p>

<div class="stat-grid">
  <div class="stat-card"><span class="stat-value"><?= $stats['today_bookings'] ?></span><span class="stat-label">Today's Bookings</span></div>
  <div class="stat-card"><span class="stat-value"><?= $stats['pending'] ?></span><span class="stat-label">Pending Approval</span></div>
  <div class="stat-card"><span class="stat-value"><?= $stats['active_sessions'] ?></span><span class="stat-label">Active Sessions</span></div>
  <div class="stat-card"><span class="stat-value"><?= $stats['occupied_rooms'] ?></span><span class="stat-label">Rooms Occupied</span></div>
  <div class="stat-card"><span class="stat-value"><?= $stats['open_maintenance'] ?></span><span class="stat-label">Open Maintenance</span></div>
</div>

<?php if ($activeSessions): ?>
<div class="panel">
  <h2>Active Sessions</h2>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Room</th><th>Booking</th><th>Customer</th><th>Started</th><th>Scheduled End</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($activeSessions as $s): ?>
        <tr>
          <td><strong><?= e($s['room_code']) ?></strong></td>
          <td><?= e($s['reference']) ?></td>
          <td><?= e($s['customer_name']) ?></td>
          <td><?= e(fmt_time($s['started_at'])) ?></td>
          <td><?= e(fmt_time($s['scheduled_end_at'])) ?></td>
          <td><a href="<?= e(STAFF_URL) ?>/sessions.php?id=<?= (int)$s['id'] ?>" class="btn btn-small">Manage</a></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>

<div class="grid grid-2">
  <div class="panel">
    <div class="flex-between">
      <h2>Today's Schedule</h2>
      <a href="<?= e(STAFF_URL) ?>/bookings.php" class="btn btn-small">View All</a>
    </div>
    <?php if (!$todayBookings): ?>
      <p class="text-muted">No bookings scheduled for today.</p>
    <?php else: ?>
      <div class="table-wrap">
        <table>
          <thead><tr><th>Time</th><th>Room</th><th>Customer</th><th>Status</th><th></th></tr></thead>
          <tbody>
            <?php foreach ($todayBookings as $b): ?>
            <tr>
              <td><?= e(fmt_time($b['scheduled_start'])) ?></td>
              <td><?= e($b['room_code']) ?></td>
              <td><?= e($b['customer_name']) ?></td>
              <td><span class="badge badge-<?= $b['status'] === 'completed' ? 'ok' : ($b['status'] === 'cancelled' ? 'bad' : 'info') ?>"><?= e(ucfirst(str_replace('_', ' ', $b['status']))) ?></span></td>
              <td><a href="<?= e(STAFF_URL) ?>/bookings.php?id=<?= (int)$b['id'] ?>" class="btn btn-small">Open</a></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>

  <div class="panel">
    <div class="flex-between">
      <h2>Pending Approval</h2>
      <a href="<?= e(STAFF_URL) ?>/bookings.php?status=pending" class="btn btn-small">View All</a>
    </div>
    <?php if (!$pendingBookings): ?>
      <p class="text-muted">No pending bookings.</p>
    <?php else: ?>
      <div class="table-wrap">
        <table>
          <thead><tr><th>Ref</th><th>Room</th><th>Customer</th><th>Date</th><th></th></tr></thead>
          <tbody>
            <?php foreach ($pendingBookings as $b): ?>
            <tr>
              <td><?= e($b['reference']) ?></td>
              <td><?= e($b['room_code']) ?></td>
              <td><?= e($b['customer_name']) ?></td>
              <td><?= e(fmt_datetime($b['scheduled_start'])) ?></td>
              <td><a href="<?= e(STAFF_URL) ?>/bookings.php?id=<?= (int)$b['id'] ?>" class="btn btn-small">Review</a></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
