<?php
/**
 * KTV RUSH — Staff Billing (Invoices & Payments)
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/csrf.php';
require_once dirname(__DIR__) . '/includes/booking_functions.php';
require_once dirname(__DIR__) . '/includes/billing_functions.php';

start_secure_session();

$user = require_role(ROLE_STAFF, ROLE_ADMIN);

$PAGE_TITLE = 'Billing';
$errors = [];
$success = [];

csrf_require();

// --- Actions ---------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string)($_POST['action'] ?? '');

    try {
        switch ($action) {
            case 'generate_invoice':
                $bookingId = (int)($_POST['booking_id'] ?? 0);
                $invoice = generate_invoice($bookingId, $user['id']);
                $success[] = "Invoice {$invoice['invoice_no']} generated. Total: " . money($invoice['total']);
                redirect(STAFF_URL . '/billing.php?invoice=' . (int)$invoice['id']);
                break;

            case 'record_payment':
                $invoiceId = (int)($_POST['invoice_id'] ?? 0);
                $amount    = (float)($_POST['amount'] ?? 0);
                $method    = (string)($_POST['method'] ?? 'cash');
                $tendered  = (float)($_POST['tendered'] ?? $amount);
                $notes     = trim((string)($_POST['notes'] ?? '')) ?: null;

                $invoice = db_row('SELECT * FROM invoices WHERE id = ?', [$invoiceId]);
                if (!$invoice) throw new RuntimeException('Invoice not found.');

                $result = record_payment(
                    (int)$invoice['booking_id'], $invoiceId, $amount, $method, $tendered, $user['id'], $notes
                );
                $success[] = "Payment recorded. Receipt {$result['receipt_no']}.";
                if ($result['change_due'] > 0) {
                    $success[] = 'Change due: ' . money($result['change_due']);
                }
                redirect(STAFF_URL . '/billing.php?invoice=' . $invoiceId);
                break;

            case 'void_payment':
                $paymentId = (int)($_POST['payment_id'] ?? 0);
                $reason = trim((string)($_POST['void_reason'] ?? '')) ?: 'Voided by staff.';
                void_payment($paymentId, $reason, $user['id']);
                $success[] = 'Payment voided.';
                break;

            default:
                $errors[] = 'Unknown action.';
        }
    } catch (Throwable $e) {
        $errors[] = $e->getMessage();
    }
}

// --- Data ------------------------------------------------------------------
$invoiceId = (int)($_GET['invoice'] ?? 0);
$bookingParam = (int)($_GET['booking'] ?? 0);

$invoice = null;
$invoiceItems = [];
$booking = null;
$payments = [];

if ($invoiceId > 0) {
    $invoice = db_row(
        'SELECT i.*, b.reference, b.scheduled_start, b.scheduled_end,
                r.code AS room_code, r.name AS room_name, cp.full_name AS customer_name, cp.phone AS customer_phone
         FROM invoices i
         JOIN bookings b ON b.id = i.booking_id
         JOIN rooms r ON r.id = b.room_id
         JOIN customer_profiles cp ON cp.id = b.customer_id
         WHERE i.id = ?',
        [$invoiceId]
    );
    if ($invoice) {
        $invoiceItems = db_all('SELECT * FROM invoice_items WHERE invoice_id = ? ORDER BY id', [$invoiceId]);
        $payments = db_all(
            'SELECT p.*, u.full_name AS received_by_name FROM payments p LEFT JOIN users u ON u.id = p.received_by
             WHERE p.invoice_id = ? ORDER BY p.paid_at DESC',
            [$invoiceId]
        );
        $booking = db_row('SELECT * FROM bookings WHERE id = ?', [$invoice['booking_id']]);
    }
} elseif ($bookingParam > 0) {
    $booking = db_row(
        'SELECT b.*, r.code AS room_code, r.name AS room_name, cp.full_name AS customer_name
         FROM bookings b JOIN rooms r ON r.id = b.room_id JOIN customer_profiles cp ON cp.id = b.customer_id
         WHERE b.id = ?',
        [$bookingParam]
    );
    $invoice = $booking ? current_invoice($bookingParam) : null;
    if ($invoice) {
        redirect(STAFF_URL . '/billing.php?invoice=' . (int)$invoice['id']);
    }
}

// Completed bookings without invoices (candidates for invoice generation)
$awaitingInvoice = db_all(
    "SELECT b.id, b.reference, b.completed_at, r.code AS room_code, cp.full_name AS customer_name
     FROM bookings b
     JOIN rooms r ON r.id = b.room_id
     JOIN customer_profiles cp ON cp.id = b.customer_id
     WHERE b.status = 'completed'
       AND NOT EXISTS (SELECT 1 FROM invoices i WHERE i.booking_id = b.id AND i.status != 'void')
     ORDER BY b.completed_at DESC LIMIT 20"
);

// Recent invoices
$recentInvoices = db_all(
    "SELECT i.*, b.reference, cp.full_name AS customer_name
     FROM invoices i
     JOIN bookings b ON b.id = i.booking_id
     JOIN customer_profiles cp ON cp.id = b.customer_id
     WHERE i.status != 'void'
     ORDER BY i.issued_at DESC LIMIT 15"
);

require dirname(__DIR__) . '/includes/header.php';
?>

<h1>Billing & Payments</h1>

<?php foreach ($errors as $err): ?><div class="flash flash-error"><?= e($err) ?></div><?php endforeach; ?>
<?php foreach ($success as $msg): ?><div class="flash flash-success"><?= e($msg) ?></div><?php endforeach; ?>

<?php if ($invoice): ?>
  <!-- ============ INVOICE VIEW ============ -->
  <div class="panel" id="invoice-print">
    <div class="flex-between no-print">
      <h2>Invoice <?= e($invoice['invoice_no']) ?></h2>
      <div class="btn-row">
        <button onclick="window.print()" class="btn btn-small">Print</button>
        <a href="<?= e(STAFF_URL) ?>/billing.php" class="btn btn-small">← Back</a>
      </div>
    </div>

    <p class="small text-muted"><?= e(setting('business_name') ?? 'KTV RUSH') ?> · <?= e(setting('business_address') ?? '') ?></p>
    <hr style="border-color: var(--border);">

    <table>
      <tr><th>Booking</th><td><?= e($invoice['reference']) ?></td><th>Issued</th><td><?= e(fmt_datetime($invoice['issued_at'])) ?></td></tr>
      <tr><th>Customer</th><td><?= e($invoice['customer_name']) ?> (<?= e($invoice['customer_phone']) ?>)</td>
          <th>Room</th><td><?= e($invoice['room_code']) ?> — <?= e($invoice['room_name']) ?></td></tr>
      <tr><th>Status</th><td><span class="badge badge-<?= $invoice['status'] === 'paid' ? 'ok' : ($invoice['status'] === 'partial' ? 'warn' : 'bad') ?>"><?= e(ucfirst($invoice['status'])) ?></span></td>
          <th>Schedule</th><td><?= e(fmt_datetime($invoice['scheduled_start'])) ?></td></tr>
    </table>

    <h3 class="mt-2">Line Items</h3>
    <table>
      <thead><tr><th>Description</th><th class="text-right">Amount</th></tr></thead>
      <tbody>
        <?php foreach ($invoiceItems as $item): ?>
        <tr>
          <td><?= e($item['description']) ?></td>
          <td class="text-right"><?= $item['amount'] < 0 ? '−' : '' ?><?= money(abs($item['amount'])) ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
      <tfoot>
        <tr><th>Total</th><td class="text-right"><strong><?= money($invoice['total']) ?></strong></td></tr>
        <tr><th>Deposit Applied</th><td class="text-right">−<?= money($invoice['deposit_applied']) ?></td></tr>
        <tr><th>Paid via Payments</th><td class="text-right">−<?= money(array_sum(array_column(array_filter($payments, fn($p) => !(int)$p['is_void']), 'amount'))) ?></td></tr>
        <tr><th>Balance Due</th><td class="text-right"><strong><?= money($invoice['balance_due']) ?></strong></td></tr>
      </tfoot>
    </table>
  </div>

  <?php if ($invoice['status'] !== 'paid' && $invoice['status'] !== 'void' && $invoice['balance_due'] > 0): ?>
  <div class="panel no-print">
    <h2>Record Payment</h2>
    <form method="post" class="form-row">
      <?= csrf_field() ?>
      <input type="hidden" name="invoice_id" value="<?= (int)$invoice['id'] ?>">
      <div class="form-group">
        <label>Amount (max <?= money($invoice['balance_due']) ?>)</label>
        <input type="number" name="amount" step="0.01" min="0.01" max="<?= e($invoice['balance_due']) ?>" value="<?= e($invoice['balance_due']) ?>" required>
      </div>
      <div class="form-group">
        <label>Method</label>
        <select name="method" onchange="if(this.value!=='cash'){document.getElementById('tendered-row').style.display='none'}else{document.getElementById('tendered-row').style.display=''}">
          <option value="cash">Cash</option><option value="gcash">GCash</option>
          <option value="card">Card</option><option value="bank">Bank</option>
        </select>
      </div>
      <div class="form-group" id="tendered-row">
        <label>Tendered (cash)</label>
        <input type="number" name="tendered" step="0.01" min="0" value="<?= e($invoice['balance_due']) ?>">
      </div>
      <div class="form-group">
        <label>Notes</label>
        <input type="text" name="notes" maxlength="255">
      </div>
      <div class="form-group" style="align-self:end">
        <button type="submit" name="action" value="record_payment" class="btn btn-success">Record Payment</button>
      </div>
    </form>
  </div>
  <?php endif; ?>

  <div class="panel">
    <h2>Payment History</h2>
    <?php if (!$payments): ?><p class="text-muted">No payments recorded against this invoice.</p><?php else: ?>
    <table>
      <thead><tr><th>Receipt</th><th>Date</th><th>Method</th><th>Amount</th><th>Tendered</th><th>Change</th><th>Received By</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($payments as $p): ?>
        <tr class="<?= (int)$p['is_void'] ? 'text-error' : '' ?>">
          <td><?= e($p['receipt_no']) ?></td>
          <td class="small"><?= e(fmt_datetime($p['paid_at'])) ?></td>
          <td><?= e(ucfirst($p['method'])) ?></td>
          <td><?= money($p['amount']) ?></td>
          <td><?= money($p['tendered']) ?></td>
          <td><?= money($p['change_due']) ?></td>
          <td><?= e($p['received_by_name'] ?? '—') ?></td>
          <td>
            <?php if (!(int)$p['is_void']): ?>
            <form method="post" onsubmit="return confirm('Void this payment?');" style="display:inline">
              <?= csrf_field() ?>
              <input type="hidden" name="payment_id" value="<?= (int)$p['id'] ?>">
              <input type="hidden" name="void_reason" value="Voided at front desk.">
              <button type="submit" name="action" value="void_payment" class="btn btn-small btn-danger">Void</button>
            </form>
            <?php else: ?>
              <span class="small">Void: <?= e($p['void_reason'] ?? '') ?></span>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </div>

<?php else: ?>
  <!-- ============ LIST VIEW ============ -->
  <?php if ($booking && $bookingParam > 0): ?>
    <div class="panel">
      <h2>Generate Invoice — <?= e($booking['reference']) ?></h2>
      <p><?= e($booking['customer_name']) ?> · <?= e($booking['room_code']) ?> · <?= e(fmt_datetime($booking['scheduled_start'])) ?></p>
      <p class="text-muted">Status: <?= e(ucfirst(str_replace('_', ' ', $booking['status']))) ?></p>
      <form method="post" onsubmit="return confirm('Generate invoice for this booking?');">
        <?= csrf_field() ?>
        <input type="hidden" name="booking_id" value="<?= (int)$booking['id'] ?>">
        <button type="submit" name="action" value="generate_invoice" class="btn btn-primary">Generate Invoice</button>
      </form>
    </div>
  <?php endif; ?>

  <div class="panel">
    <h2>Completed Bookings Awaiting Invoice</h2>
    <?php if (!$awaitingInvoice): ?><p class="text-muted">All completed bookings have invoices.</p><?php else: ?>
    <table>
      <thead><tr><th>Reference</th><th>Customer</th><th>Room</th><th>Completed</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($awaitingInvoice as $b): ?>
        <tr>
          <td><?= e($b['reference']) ?></td>
          <td><?= e($b['customer_name']) ?></td>
          <td><?= e($b['room_code']) ?></td>
          <td class="small"><?= e(fmt_datetime($b['completed_at'])) ?></td>
          <td><a href="<?= e(STAFF_URL) ?>/billing.php?booking=<?= (int)$b['id'] ?>" class="btn btn-small btn-primary">Generate Invoice</a></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </div>

  <div class="panel table-wrap">
    <h2>Recent Invoices</h2>
    <table>
      <thead><tr><th>Invoice</th><th>Booking</th><th>Customer</th><th>Issued</th><th>Total</th><th>Balance</th><th>Status</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($recentInvoices as $inv): ?>
        <tr>
          <td><strong><?= e($inv['invoice_no']) ?></strong></td>
          <td><?= e($inv['reference']) ?></td>
          <td><?= e($inv['customer_name']) ?></td>
          <td class="small"><?= e(fmt_datetime($inv['issued_at'])) ?></td>
          <td><?= money($inv['total']) ?></td>
          <td><?= money($inv['balance_due']) ?></td>
          <td><span class="badge badge-<?= $inv['status'] === 'paid' ? 'ok' : ($inv['status'] === 'partial' ? 'warn' : 'bad') ?>"><?= e(ucfirst($inv['status'])) ?></span></td>
          <td><a href="<?= e(STAFF_URL) ?>/billing.php?invoice=<?= (int)$inv['id'] ?>" class="btn btn-small">View</a></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
