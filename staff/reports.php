<?php
/**
 * KTV RUSH — Staff Reports
 * Booking report, payment report with CSV export.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/booking_functions.php';

start_secure_session();

$user = require_role(ROLE_STAFF, ROLE_ADMIN);

$PAGE_TITLE = 'Reports';

$report = (string)($_GET['report'] ?? 'bookings');
$dateFrom = (string)($_GET['date_from'] ?? date('Y-m-01'));
$dateTo   = (string)($_GET['date_to'] ?? date('Y-m-d'));

// --- CSV Export -------------------------------------------------------------
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    if ($report === 'bookings') {
        $rows = db_all(
            'SELECT * FROM vw_booking_report WHERE booking_date BETWEEN ? AND ? ORDER BY booking_date DESC',
            [$dateFrom, $dateTo]
        );
        csv_export("ktv-rush-bookings-{$dateFrom}-{$dateTo}.csv",
            ['Reference','Customer','Phone','Category','Room','Guests','Start','End','Hours','Status','Deposit Required','Deposit Paid','Invoice Total','Balance Due','Invoice Status'],
            array_map(fn($r) => [
                $r['reference'], $r['customer_name'], $r['customer_phone'], $r['category_name'],
                $r['room_code'], $r['guests'], $r['scheduled_start'], $r['scheduled_end'],
                $r['booked_hours'], $r['status'], $r['deposit_required'], $r['deposit_paid'],
                $r['invoice_total'], $r['balance_due'], $r['invoice_status'],
            ], $rows)
        );
    } elseif ($report === 'payments') {
        $rows = db_all(
            "SELECT * FROM vw_payment_report WHERE DATE(paid_at) BETWEEN ? AND ? ORDER BY paid_at DESC",
            [$dateFrom, $dateTo]
        );
        csv_export("ktv-rush-payments-{$dateFrom}-{$dateTo}.csv",
            ['Receipt','Booking','Customer','Amount','Method','Paid At','Received By','State','Source'],
            array_map(fn($r) => [
                $r['receipt_no'] ?? $r['COALESCE(bp.reference,\'DEPOSIT\')'] ?? '',
                $r['booking_reference'] ?? $r['reference'] ?? '',
                $r['customer_name'] ?? $r['full_name'] ?? '',
                $r['amount'] ?? $r['CASE WHEN bp.type=\'refund\' THEN -bp.amount ELSE bp.amount END'] ?? '',
                $r['method'], $r['paid_at'] ?? $r['created_at'] ?? '',
                $r['received_by'] ?? $r['full_name'] ?? '',
                $r['payment_state'] ?? $r['posted'] ?? '',
                $r['payment_source'] ?? $r['CONCAT(\'booking \', bp.type)'] ?? '',
            ], $rows)
        );
    }
}

// --- Report data -------------------------------------------------------------
$bookingRows = [];
$paymentRows = [];
$statusSummary = [];

if ($report === 'bookings') {
    $bookingRows = db_all(
        'SELECT * FROM vw_booking_report WHERE booking_date BETWEEN ? AND ? ORDER BY booking_date DESC LIMIT 200',
        [$dateFrom, $dateTo]
    );
} elseif ($report === 'payments') {
    $paymentRows = db_all(
        "SELECT p.id, p.receipt_no, b.reference, cp.full_name AS customer_name, p.amount, p.method, p.paid_at, p.is_void,
                u.full_name AS received_by
         FROM payments p
         JOIN bookings b ON b.id = p.booking_id
         JOIN customer_profiles cp ON cp.id = b.customer_id
         LEFT JOIN users u ON u.id = p.received_by
         WHERE DATE(p.paid_at) BETWEEN ? AND ?
         ORDER BY p.paid_at DESC LIMIT 200",
        [$dateFrom, $dateTo]
    );
    // Also deposits
    $depositRows = db_all(
        "SELECT bp.id, bp.reference AS receipt_no, b.reference, cp.full_name AS customer_name,
                CASE WHEN bp.type = 'refund' THEN -bp.amount ELSE bp.amount END AS amount,
                bp.method, bp.created_at AS paid_at, 0 AS is_void, bp.type,
                u.full_name AS received_by
         FROM booking_payments bp
         JOIN bookings b ON b.id = bp.booking_id
         JOIN customer_profiles cp ON cp.id = b.customer_id
         LEFT JOIN users u ON u.id = bp.received_by
         WHERE DATE(bp.created_at) BETWEEN ? AND ?
         ORDER BY bp.created_at DESC LIMIT 200",
        [$dateFrom, $dateTo]
    );
    $paymentRows = array_merge($paymentRows, $depositRows);
    usort($paymentRows, fn($a, $b) => strcmp($b['paid_at'], $a['paid_at']));
} elseif ($report === 'status-summary') {
    $statusSummary = db_all('SELECT * FROM vw_booking_status_summary ORDER BY booking_count DESC');
}

require dirname(__DIR__) . '/includes/header.php';
?>

<h1>Reports</h1>

<div class="panel no-print">
  <form method="get" class="form-row">
    <input type="hidden" name="report" value="<?= e($report) ?>">
    <div class="form-group">
      <label>Report</label>
      <select name="report" onchange="this.form.submit()">
        <option value="bookings" <?= $report === 'bookings' ? 'selected' : '' ?>>Booking Report</option>
        <option value="payments" <?= $report === 'payments' ? 'selected' : '' ?>>Payment Report</option>
        <option value="status-summary" <?= $report === 'status-summary' ? 'selected' : '' ?>>Status Summary</option>
      </select>
    </div>
    <div class="form-group">
      <label>From</label>
      <input type="date" name="date_from" value="<?= e($dateFrom) ?>">
    </div>
    <div class="form-group">
      <label>To</label>
      <input type="date" name="date_to" value="<?= e($dateTo) ?>">
    </div>
    <div class="form-group" style="align-self:end">
      <button type="submit" class="btn">Apply</button>
      <a href="?report=<?= e($report) ?>&date_from=<?= e($dateFrom) ?>&date_to=<?= e($dateTo) ?>&export=csv" class="btn btn-success">Export CSV</a>
    </div>
  </form>
</div>

<?php if ($report === 'bookings'): ?>
  <div class="panel table-wrap">
    <h2>Booking Report <?= e($dateFrom) ?> → <?= e($dateTo) ?></h2>
    <table>
      <thead><tr><th>Ref</th><th>Customer</th><th>Room</th><th>Date</th><th>Hours</th><th>Status</th><th>Deposit</th><th>Invoice</th><th>Balance</th></tr></thead>
      <tbody>
        <?php foreach ($bookingRows as $r): ?>
        <tr>
          <td><?= e($r['reference']) ?></td>
          <td><?= e($r['customer_name']) ?></td>
          <td><?= e($r['room_code']) ?></td>
          <td class="small"><?= e($r['booking_date']) ?></td>
          <td><?= e($r['booked_hours']) ?></td>
          <td><span class="badge badge-info"><?= e($r['status']) ?></span></td>
          <td><?= money($r['deposit_paid']) ?>/<?= money($r['deposit_required']) ?></td>
          <td><?= money($r['invoice_total']) ?></td>
          <td><?= money($r['balance_due']) ?></td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$bookingRows): ?><tr><td colspan="9" class="text-muted">No data for this period.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>

<?php elseif ($report === 'payments'): ?>
  <div class="panel table-wrap">
    <h2>Payment Report <?= e($dateFrom) ?> → <?= e($dateTo) ?></h2>
    <table>
      <thead><tr><th>Receipt</th><th>Booking</th><th>Customer</th><th>Amount</th><th>Method</th><th>Date</th><th>Received By</th><th>State</th></tr></thead>
      <tbody>
        <?php foreach ($paymentRows as $r): ?>
        <tr class="<?= (int)($r['is_void'] ?? 0) ? 'text-error' : '' ?>">
          <td><?= e($r['receipt_no'] ?? '') ?></td>
          <td><?= e($r['reference'] ?? '') ?></td>
          <td><?= e($r['customer_name'] ?? '') ?></td>
          <td><?= money($r['amount']) ?></td>
          <td><?= e(ucfirst($r['method'])) ?></td>
          <td class="small"><?= e(fmt_datetime($r['paid_at'])) ?></td>
          <td><?= e($r['received_by'] ?? '—') ?></td>
          <td><?= (int)($r['is_void'] ?? 0) ? 'Void' : (isset($r['type']) ? e(ucfirst($r['type'])) : 'Posted') ?></td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$paymentRows): ?><tr><td colspan="8" class="text-muted">No payments in this period.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>

<?php elseif ($report === 'status-summary'): ?>
  <div class="panel table-wrap">
    <h2>Booking Status Summary</h2>
    <table>
      <thead><tr><th>Status</th><th>Count</th><th>Est. Room Charge</th><th>Invoiced Total</th></tr></thead>
      <tbody>
        <?php foreach ($statusSummary as $s): ?>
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
<?php endif; ?>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
