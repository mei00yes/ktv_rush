<?php
/**
 * KTV RUSH — Manager Reports (Revenue, Utilization, Staff, Customers)
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';

start_secure_session();

$user = require_role(ROLE_ADMIN);

$PAGE_TITLE = 'Manager Reports';

$report = (string)($_GET['report'] ?? 'revenue');
$dateFrom = (string)($_GET['date_from'] ?? date('Y-m-01'));
$dateTo   = (string)($_GET['date_to'] ?? date('Y-m-d'));

// --- CSV Export -------------------------------------------------------------
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    switch ($report) {
        case 'revenue':
            $rows = db_all('SELECT * FROM vw_revenue_report WHERE report_date BETWEEN ? AND ? ORDER BY report_date', [$dateFrom, $dateTo]);
            csv_export("ktv-rush-revenue-{$dateFrom}-{$dateTo}.csv",
                ['Date','Invoices','Room Charge','Extension','Overtime','Service Fee','Discount','Tax','Invoiced Total','Collected','Deposits','Outstanding'],
                array_map(fn($r) => [$r['report_date'],$r['invoice_count'],$r['room_charge'],$r['extension_charge'],$r['overtime_charge'],$r['service_charge'],$r['discount'],$r['tax'],$r['invoiced_total'],$r['collected_payments'],$r['deposits_collected'],$r['outstanding_balance']], $rows));
            break;
        case 'utilization':
            $rows = db_all('SELECT * FROM vw_room_utilization ORDER BY session_hours DESC');
            csv_export('ktv-rush-room-utilization.csv',
                ['Room Code','Room Name','Category','Status','Sessions','Minutes','Hours','Open Maintenance','Invoiced Total'],
                array_map(fn($r) => [$r['room_code'],$r['room_name'],$r['category_name'],$r['current_status'],$r['session_count'],$r['session_minutes'],$r['session_hours'],$r['open_maintenance'],$r['invoiced_total']], $rows));
            break;
        case 'staff':
            $rows = db_all('SELECT * FROM vw_staff_operations ORDER BY collected_total DESC');
            csv_export('ktv-rush-staff-operations.csv',
                ['Staff','Role','Bookings Created','Bookings Confirmed','Invoices Issued','Payments Received','Collected Total','Deposits Recorded','Sessions Opened','Last Login'],
                array_map(fn($r) => [$r['staff_name'],$r['role_name'],$r['bookings_created'],$r['bookings_confirmed'],$r['invoices_issued'],$r['payments_received'],$r['collected_total'],$r['deposits_recorded'],$r['sessions_opened'],$r['last_login_at']], $rows));
            break;
        case 'customers':
            $rows = db_all('SELECT * FROM vw_customer_booking_history ORDER BY total_spend DESC');
            csv_export('ktv-rush-customer-history.csv',
                ['Customer','Phone','Email','Registered','Total Bookings','Completed','Cancelled','Total Spend','Last Booking'],
                array_map(fn($r) => [$r['customer_name'],$r['customer_phone'],$r['customer_email'],$r['registered_account'],$r['total_bookings'],$r['completed_bookings'],$r['cancelled_bookings'],$r['total_spend'],$r['last_booking_start']], $rows));
            break;
    }
}

// --- Report data -------------------------------------------------------------
$revenueRows = [];
$utilizationRows = [];
$staffRows = [];
$customerRows = [];

if ($report === 'revenue') {
    $revenueRows = db_all('SELECT * FROM vw_revenue_report WHERE report_date BETWEEN ? AND ? ORDER BY report_date DESC', [$dateFrom, $dateTo]);
} elseif ($report === 'utilization') {
    $utilizationRows = db_all('SELECT * FROM vw_room_utilization ORDER BY session_hours DESC');
} elseif ($report === 'staff') {
    $staffRows = db_all('SELECT * FROM vw_staff_operations ORDER BY collected_total DESC');
} elseif ($report === 'customers') {
    $customerRows = db_all('SELECT * FROM vw_customer_booking_history ORDER BY total_spend DESC');
}

require dirname(__DIR__) . '/includes/header.php';
?>

<h1>Manager Reports</h1>

<div class="panel no-print">
  <form method="get" class="form-row">
    <div class="form-group">
      <label>Report</label>
      <select name="report" onchange="this.form.submit()">
        <option value="revenue" <?= $report === 'revenue' ? 'selected' : '' ?>>Revenue Report</option>
        <option value="utilization" <?= $report === 'utilization' ? 'selected' : '' ?>>Room Utilization</option>
        <option value="staff" <?= $report === 'staff' ? 'selected' : '' ?>>Staff Operations</option>
        <option value="customers" <?= $report === 'customers' ? 'selected' : '' ?>>Customer History</option>
      </select>
    </div>
    <?php if ($report === 'revenue'): ?>
    <div class="form-group">
      <label>From</label>
      <input type="date" name="date_from" value="<?= e($dateFrom) ?>">
    </div>
    <div class="form-group">
      <label>To</label>
      <input type="date" name="date_to" value="<?= e($dateTo) ?>">
    </div>
    <?php endif; ?>
    <div class="form-group" style="align-self:end">
      <button type="submit" class="btn">Apply</button>
      <a href="?report=<?= e($report) ?>&date_from=<?= e($dateFrom) ?>&date_to=<?= e($dateTo) ?>&export=csv" class="btn btn-success">Export CSV</a>
    </div>
  </form>
</div>

<?php if ($report === 'revenue'): ?>
<div class="panel table-wrap">
  <h2>Revenue Report <?= e($dateFrom) ?> → <?= e($dateTo) ?></h2>
  <table>
    <thead><tr><th>Date</th><th>Invoices</th><th>Room</th><th>Extensions</th><th>Tax</th><th>Invoiced</th><th>Collected</th><th>Deposits</th><th>Outstanding</th></tr></thead>
    <tbody>
      <?php foreach ($revenueRows as $r): ?>
      <tr>
        <td><?= e($r['report_date']) ?></td>
        <td><?= e($r['invoice_count']) ?></td>
        <td><?= money($r['room_charge']) ?></td>
        <td><?= money($r['extension_charge']) ?></td>
        <td><?= money($r['tax']) ?></td>
        <td><strong><?= money($r['invoiced_total']) ?></strong></td>
        <td class="text-success"><?= money($r['collected_payments']) ?></td>
        <td><?= money($r['deposits_collected']) ?></td>
        <td class="<?= $r['outstanding_balance'] > 0 ? 'text-error' : '' ?>"><?= money($r['outstanding_balance']) ?></td>
      </tr>
      <?php endforeach; ?>
      <?php if (!$revenueRows): ?><tr><td colspan="9" class="text-muted">No revenue data for this period.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>

<?php elseif ($report === 'utilization'): ?>
<div class="panel table-wrap">
  <h2>Room Utilization</h2>
  <table>
    <thead><tr><th>Room</th><th>Category</th><th>Status</th><th>Sessions</th><th>Hours</th><th>Open Maint.</th><th>Invoiced Total</th></tr></thead>
    <tbody>
      <?php foreach ($utilizationRows as $r): ?>
      <tr>
        <td><strong><?= e($r['room_code']) ?></strong> <?= e($r['room_name']) ?></td>
        <td><?= e($r['category_name']) ?></td>
        <td><span class="badge badge-<?= $r['current_status'] === 'available' ? 'ok' : ($r['current_status'] === 'maintenance' ? 'bad' : 'warn') ?>"><?= e(ucfirst($r['current_status'])) ?></span></td>
        <td><?= e($r['session_count']) ?></td>
        <td><?= e($r['session_hours']) ?></td>
        <td><?= $r['open_maintenance'] > 0 ? '<span class="text-error">' . e($r['open_maintenance']) . '</span>' : '0' ?></td>
        <td><?= money($r['invoiced_total']) ?></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php elseif ($report === 'staff'): ?>
<div class="panel table-wrap">
  <h2>Staff Operations</h2>
  <table>
    <thead><tr><th>Staff</th><th>Role</th><th>Bookings Created</th><th>Confirmed</th><th>Invoices</th><th>Payments</th><th>Collected</th><th>Sessions Opened</th><th>Last Login</th></tr></thead>
    <tbody>
      <?php foreach ($staffRows as $r): ?>
      <tr>
        <td><strong><?= e($r['staff_name']) ?></strong></td>
        <td><?= e($r['role_name']) ?></td>
        <td><?= e($r['bookings_created']) ?></td>
        <td><?= e($r['bookings_confirmed']) ?></td>
        <td><?= e($r['invoices_issued']) ?></td>
        <td><?= e($r['payments_received']) ?></td>
        <td><?= money($r['collected_total']) ?></td>
        <td><?= e($r['sessions_opened']) ?></td>
        <td class="small"><?= e(fmt_datetime($r['last_login_at'])) ?></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php elseif ($report === 'customers'): ?>
<div class="panel table-wrap">
  <h2>Customer Booking History</h2>
  <table>
    <thead><tr><th>Customer</th><th>Phone</th><th>Email</th><th>Registered</th><th>Total</th><th>Completed</th><th>Cancelled</th><th>Total Spend</th><th>Last Booking</th></tr></thead>
    <tbody>
      <?php foreach ($customerRows as $r): ?>
      <tr>
        <td><strong><?= e($r['customer_name']) ?></strong></td>
        <td><?= e($r['customer_phone']) ?></td>
        <td class="small"><?= e($r['customer_email']) ?></td>
        <td><?= $r['registered_account'] ? 'Yes' : 'No' ?></td>
        <td><?= e($r['total_bookings']) ?></td>
        <td><?= e($r['completed_bookings']) ?></td>
        <td><?= e($r['cancelled_bookings']) ?></td>
        <td><?= money($r['total_spend']) ?></td>
        <td class="small"><?= e(fmt_datetime($r['last_booking_start'])) ?></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
