<?php
/**
 * KTV RUSH — Manager Dashboard
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';

start_secure_session();

$user = require_role(ROLE_ADMIN);

$PAGE_TITLE = 'Manager Dashboard';

$stats = [
    'total_bookings'  => (int)db_val('SELECT COUNT(*) FROM bookings'),
    'today_bookings'  => (int)db_val('SELECT COUNT(*) FROM bookings WHERE DATE(scheduled_start) = CURDATE()'),
    'active_sessions' => (int)db_val("SELECT COUNT(*) FROM room_sessions WHERE status = 'active'"),
    'total_rooms'     => (int)db_val('SELECT COUNT(*) FROM rooms WHERE is_active = 1'),
    'total_customers' => (int)db_val('SELECT COUNT(*) FROM customer_profiles'),
    'total_staff'     => (int)db_val("SELECT COUNT(*) FROM users u JOIN roles r ON r.id = u.role_id WHERE r.code IN ('staff','admin') AND u.is_active = 1"),
];

$revenue = db_row(
    "SELECT COALESCE(SUM(total), 0) AS invoiced, COALESCE(SUM(balance_due), 0) AS outstanding
     FROM invoices WHERE status != 'void'"
);
$collected = db_row(
    "SELECT COALESCE(SUM(amount), 0) AS payments FROM payments WHERE is_void = 0"
);
$deposits = db_val(
    "SELECT COALESCE(SUM(CASE WHEN type = 'refund' THEN -amount ELSE amount END), 0)
     FROM booking_payments"
);

$statusDist = db_all('SELECT * FROM vw_booking_status_summary ORDER BY booking_count DESC');
$roomUtil = db_all('SELECT * FROM vw_room_utilization ORDER BY session_hours DESC LIMIT 10');
$recentBookings = db_all(
    "SELECT b.reference, b.status, b.scheduled_start, cp.full_name AS customer_name, r.code AS room_code
     FROM bookings b
     JOIN customer_profiles cp ON cp.id = b.customer_id
     JOIN rooms r ON r.id = b.room_id
     ORDER BY b.created_at DESC LIMIT 10"
);

require dirname(__DIR__) . '/includes/header.php';
?>

<h1>Manager Dashboard</h1>
<p class="text-muted">Welcome, <?= e($user['full_name']) ?> · <?= e(date('l, M j, Y')) ?></p>

<div class="stat-grid">
  <div class="stat-card"><span class="stat-value"><?= $stats['total_bookings'] ?></span><span class="stat-label">Total Bookings</span></div>
  <div class="stat-card"><span class="stat-value"><?= $stats['today_bookings'] ?></span><span class="stat-label">Today</span></div>
  <div class="stat-card"><span class="stat-value"><?= $stats['active_sessions'] ?></span><span class="stat-label">Active Sessions</span></div>
  <div class="stat-card"><span class="stat-value"><?= $stats['total_rooms'] ?></span><span class="stat-label">Rooms</span></div>
  <div class="stat-card"><span class="stat-value"><?= $stats['total_customers'] ?></span><span class="stat-label">Customers</span></div>
  <div class="stat-card"><span class="stat-value"><?= $stats['total_staff'] ?></span><span class="stat-label">Staff</span></div>
</div>

<div class="stat-grid">
  <div class="stat-card"><span class="stat-value"><?= money($revenue['invoiced']) ?></span><span class="stat-label">Total Invoiced</span></div>
  <div class="stat-card"><span class="stat-value"><?= money($collected['payments']) ?></span><span class="stat-label">Payments Collected</span></div>
  <div class="stat-card"><span class="stat-value"><?= money($deposits) ?></span><span class="stat-label">Deposits (net)</span></div>
  <div class="stat-card"><span class="stat-value"><?= money($revenue['outstanding']) ?></span><span class="stat-label">Outstanding</span></div>
</div>

<div class="grid grid-2">
  <div class="panel">
    <div class="flex-between">
      <h2>Booking Status Distribution</h2>
      <a href="<?= e(MANAGER_URL) ?>/reports.php" class="btn btn-small">Full Reports</a>
    </div>
    <table>
      <thead><tr><th>Status</th><th>Count</th><th>Est. Value</th><th>Invoiced</th></tr></thead>
      <tbody>
        <?php foreach ($statusDist as $s): ?>
        <tr>
          <td><span class="badge badge-info"><?= e($s['status_name']) ?></span></td>
          <td><?= e($s['booking_count']) ?></td>
          <td><?= money($s['estimated_room_charge']) ?></td>
          <td><?= money($s['invoiced_total']) ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <div class="panel">
    <h2>Top Rooms by Usage</h2>
    <table>
      <thead><tr><th>Room</th><th>Category</th><th>Sessions</th><th>Hours</th><th>Invoiced</th></tr></thead>
      <tbody>
        <?php foreach ($roomUtil as $r): ?>
        <tr>
          <td><?= e($r['room_code']) ?></td>
          <td><?= e($r['category_name']) ?></td>
          <td><?= e($r['session_count']) ?></td>
          <td><?= e($r['session_hours']) ?></td>
          <td><?= money($r['invoiced_total']) ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="panel table-wrap">
  <h2>Recent Booking Activity</h2>
  <table>
    <thead><tr><th>Reference</th><th>Customer</th><th>Room</th><th>Schedule</th><th>Status</th></tr></thead>
    <tbody>
      <?php foreach ($recentBookings as $b): ?>
      <tr>
        <td><?= e($b['reference']) ?></td>
        <td><?= e($b['customer_name']) ?></td>
        <td><?= e($b['room_code']) ?></td>
        <td class="small"><?= e(fmt_datetime($b['scheduled_start'])) ?></td>
        <td><span class="badge badge-info"><?= e(ucfirst(str_replace('_', ' ', $b['status']))) ?></span></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
