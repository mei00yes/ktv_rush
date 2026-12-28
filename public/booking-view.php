<?php
/**
 * KTV RUSH — Booking Details (Customer view + cancellation)
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/csrf.php';
require_once dirname(__DIR__) . '/includes/booking_functions.php';
require_once dirname(__DIR__) . '/includes/billing_functions.php';

start_secure_session();

$user = require_login();

$bookingId = (int)($_GET['id'] ?? 0);
$booking = db_row(
    'SELECT b.*, r.code AS room_code, r.name AS room_name, r.floor,
            rc.name AS category_name, rc.hourly_rate,
            cp.full_name AS customer_name, cp.phone AS customer_phone, cp.email AS customer_email
     FROM bookings b
     JOIN rooms r ON r.id = b.room_id
     JOIN room_categories rc ON rc.id = b.category_id
     JOIN customer_profiles cp ON cp.id = b.customer_id
     WHERE b.id = ?',
    [$bookingId]
);

if (!$booking) {
    http_response_code(404);
    $PAGE_TITLE = 'Not Found';
    require dirname(__DIR__) . '/includes/header.php';
    echo '<div class="panel"><h1>Booking Not Found</h1><p>The booking you requested does not exist.</p></div>';
    require dirname(__DIR__) . '/includes/footer.php';
    exit;
}

// Authorization: owner, staff, or admin
$customer = db_row('SELECT * FROM customer_profiles WHERE user_id = ?', [$user['id']]);
$isOwner = $customer && (int)$customer['id'] === (int)$booking['customer_id'];
$isStaff = in_array($user['role_code'], [ROLE_STAFF, ROLE_ADMIN], true);

if (!$isOwner && !$isStaff) {
    http_response_code(403);
    $PAGE_TITLE = 'Access Denied';
    require dirname(__DIR__) . '/includes/header.php';
    echo '<div class="panel"><h1>Access Denied</h1><p>You cannot view this booking.</p></div>';
    require dirname(__DIR__) . '/includes/footer.php';
    exit;
}

$PAGE_TITLE = 'Booking ' . $booking['reference'];

// --- Cancellation ----------------------------------------------------------
$errors = [];
csrf_require();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel'])) {
    if (!$isOwner && !$isStaff) {
        $errors[] = 'You are not allowed to cancel this booking.';
    } elseif (!in_array($booking['status'], ['pending', 'confirmed'], true)) {
        $errors[] = 'This booking cannot be cancelled in its current status.';
    } else {
        $reason = trim((string)($_POST['cancel_reason'] ?? ''));
        $windowHours = (float)(setting('cancellation_window_hours') ?? 6);
        $feePercent  = (float)(setting('cancellation_fee_percent') ?? 50);

        $startDt = new DateTime($booking['scheduled_start']);
        $hoursUntil = ($startDt->getTimestamp() - time()) / 3600;
        $refundable = $hoursUntil >= $windowHours;

        $pdo = db();
        $pdo->beginTransaction();
        try {
            db_exec(
                "UPDATE bookings SET status = 'cancelled', cancelled_at = ?, cancel_reason = ? WHERE id = ?",
                [now_datetime(), $reason ?: 'Cancelled by customer.', $bookingId]
            );
            db_insert(
                'INSERT INTO booking_history (booking_id, status, note, changed_by) VALUES (?, \'cancelled\', ?, ?)',
                [$bookingId, $reason ?: 'Cancelled.', $user['id']]
            );

            // Refund logic
            $depositPaid = (float)db_val(
                "SELECT COALESCE(SUM(CASE WHEN type='refund' THEN -amount ELSE amount END),0)
                 FROM booking_payments WHERE booking_id = ? AND type IN ('deposit','refund')",
                [$bookingId]
            );
            if ($depositPaid > 0) {
                if ($refundable) {
                    record_refund($bookingId, $depositPaid, 'cash', $user['id']);
                } else {
                    $refundAmount = round($depositPaid * (1 - $feePercent / 100), 2);
                    if ($refundAmount > 0) {
                        record_refund($bookingId, $refundAmount, 'cash', $user['id']);
                    }
                }
            }

            $pdo->commit();
            audit_log('BOOKING_CANCELLED', 'booking', $booking['reference'], $reason);
            flash('success', 'Booking cancelled.' . ($refundable ? ' Deposit refunded in full.' : " Late cancellation fee of {$feePercent}% applied."));
            redirect(PUBLIC_URL . '/booking-view.php?id=' . $bookingId);
        } catch (Throwable $e) {
            $pdo->rollBack();
            $errors[] = 'Cancellation failed: ' . $e->getMessage();
        }
    }
}

// --- Load related data -----------------------------------------------------
$history = db_all('SELECT * FROM booking_history WHERE booking_id = ? ORDER BY created_at', [$bookingId]);
$payments = db_all('SELECT * FROM booking_payments WHERE booking_id = ? ORDER BY created_at', [$bookingId]);
$invoice = current_invoice($bookingId);
$invoiceItems = $invoice ? db_all('SELECT * FROM invoice_items WHERE invoice_id = ?', [$invoice['id']]) : [];
$session = db_row('SELECT * FROM room_sessions WHERE booking_id = ? ORDER BY id DESC LIMIT 1', [$bookingId]);

$canCancel = $isOwner && in_array($booking['status'], ['pending', 'confirmed'], true);

require dirname(__DIR__) . '/includes/header.php';
?>

<div class="flex-between">
  <h1>Booking <?= e($booking['reference']) ?></h1>
  <span class="badge badge-<?= e(
      match ($booking['status']) {
          'completed' => 'ok', 'cancelled' => 'bad',
          'in_session' => 'active', 'confirmed' => 'info',
          'checked_in' => 'info', default => 'warn',
      }
  ) ?>"><?= e(ucfirst(str_replace('_', ' ', $booking['status']))) ?></span>
</div>

<?php foreach ($errors as $err): ?>
  <div class="flash flash-error"><?= e($err) ?></div>
<?php endforeach; ?>

<div class="grid grid-2">
  <div>
    <div class="panel">
      <h2>Details</h2>
      <table>
        <tr><th>Room</th><td><?= e($booking['room_code']) ?> — <?= e($booking['room_name']) ?> (<?= e($booking['floor']) ?>)</td></tr>
        <tr><th>Category</th><td><?= e($booking['category_name']) ?></td></tr>
        <tr><th>Customer</th><td><?= e($booking['customer_name']) ?><br><span class="small"><?= e($booking['customer_phone']) ?></span></td></tr>
        <tr><th>Guests</th><td><?= e($booking['guests']) ?></td></tr>
        <tr><th>Start</th><td><?= e(fmt_datetime($booking['scheduled_start'])) ?></td></tr>
        <tr><th>End</th><td><?= e(fmt_datetime($booking['scheduled_end'])) ?></td></tr>
        <tr><th>Deposit Required</th><td><?= money($booking['deposit_required']) ?></td></tr>
        <tr><th>Est. Room Charge</th><td><?= money($booking['room_charge_estimate']) ?></td></tr>
        <?php if ($booking['notes']): ?>
        <tr><th>Notes</th><td><?= e($booking['notes']) ?></td></tr>
        <?php endif; ?>
        <?php if ($booking['cancel_reason']): ?>
        <tr><th>Cancellation Reason</th><td class="text-error"><?= e($booking['cancel_reason']) ?></td></tr>
        <?php endif; ?>
      </table>
    </div>

    <?php if ($canCancel): ?>
    <div class="panel">
      <h2>Cancel Booking</h2>
      <?php
        $windowHours = (float)(setting('cancellation_window_hours') ?? 6);
        $hoursUntil = (new DateTime($booking['scheduled_start']))->getTimestamp() / 3600 - time() / 3600;
      ?>
      <p class="small">Cancellations at least <?= e($windowHours) ?> hours before the session are fully refundable.
      Later cancellations incur a <?= e(setting('cancellation_fee_percent') ?? 50) ?>% fee on the deposit.</p>
      <form method="post" onsubmit="return confirm('Are you sure you want to cancel this booking?');">
        <?= csrf_field() ?>
        <div class="form-group">
          <label for="cancel_reason">Reason (optional)</label>
          <input type="text" id="cancel_reason" name="cancel_reason" maxlength="255">
        </div>
        <button type="submit" name="cancel" value="1" class="btn btn-danger">Cancel This Booking</button>
      </form>
    </div>
    <?php endif; ?>
  </div>

  <div>
    <?php if ($invoice): ?>
    <div class="panel">
      <h2>Invoice <?= e($invoice['invoice_no']) ?></h2>
      <table>
        <?php foreach ($invoiceItems as $item): ?>
        <tr>
          <td><?= e($item['description']) ?></td>
          <td class="text-right"><?= money($item['amount']) ?></td>
        </tr>
        <?php endforeach; ?>
        <tr><th>Total</th><td class="text-right"><strong><?= money($invoice['total']) ?></strong></td></tr>
        <tr><th>Deposit Applied</th><td class="text-right">−<?= money($invoice['deposit_applied']) ?></td></tr>
        <tr><th>Balance Due</th><td class="text-right"><strong><?= money($invoice['balance_due']) ?></strong></td></tr>
        <tr><th>Status</th><td class="text-right"><span class="badge badge-<?= $invoice['status'] === 'paid' ? 'ok' : ($invoice['status'] === 'partial' ? 'warn' : 'bad') ?>"><?= e(ucfirst($invoice['status'])) ?></span></td></tr>
      </table>
    </div>
    <?php endif; ?>

    <div class="panel">
      <h2>Payment History</h2>
      <?php if (!$payments): ?>
        <p class="text-muted">No payments recorded yet.</p>
      <?php else: ?>
        <table>
          <thead><tr><th>Date</th><th>Type</th><th>Method</th><th>Amount</th><th>Ref</th></tr></thead>
          <tbody>
            <?php foreach ($payments as $p): ?>
            <tr>
              <td><?= e(fmt_datetime($p['created_at'])) ?></td>
              <td><?= e(ucfirst($p['type'])) ?></td>
              <td><?= e(ucfirst($p['method'])) ?></td>
              <td class="<?= $p['type'] === 'refund' ? 'text-warning' : '' ?>"><?= $p['type'] === 'refund' ? '−' : '' ?><?= money($p['amount']) ?></td>
              <td class="small"><?= e($p['reference'] ?? '') ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </div>

    <div class="panel">
      <h2>History</h2>
      <table>
        <tbody>
          <?php foreach ($history as $h): ?>
          <tr>
            <td class="small text-muted" style="width: 140px;"><?= e(fmt_datetime($h['created_at'])) ?></td>
            <td><span class="badge badge-info"><?= e(ucfirst(str_replace('_', ' ', $h['status']))) ?></span></td>
            <td class="small"><?= e($h['note'] ?? '') ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
