<?php
/**
 * KTV RUSH — Staff Booking Management
 * List, search, confirm, check-in, cancel bookings.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/csrf.php';
require_once dirname(__DIR__) . '/includes/booking_functions.php';
require_once dirname(__DIR__) . '/includes/billing_functions.php';

start_secure_session();

$user = require_role(ROLE_STAFF, ROLE_ADMIN);

$PAGE_TITLE = 'Booking Management';
$errors = [];
$success = [];

// --- Filters ---------------------------------------------------------------
$statusFilter = (string)($_GET['status'] ?? '');
$search       = trim((string)($_GET['q'] ?? ''));
$dateFilter   = (string)($_GET['date'] ?? '');
$page         = max(1, (int)($_GET['page'] ?? 1));
$perPage      = 20;

$where = ['1=1'];
$params = [];
if ($statusFilter && in_array($statusFilter, ['pending','confirmed','checked_in','in_session','completed','cancelled'], true)) {
    $where[] = 'b.status = ?';
    $params[] = $statusFilter;
}
if ($dateFilter && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFilter)) {
    $where[] = 'DATE(b.scheduled_start) = ?';
    $params[] = $dateFilter;
}
if ($search !== '') {
    $where[] = '(b.reference LIKE ? OR cp.full_name LIKE ? OR cp.phone LIKE ? OR r.code LIKE ?)';
    $like = "%{$search}%";
    array_push($params, $like, $like, $like, $like);
}
$whereSql = implode(' AND ', $where);

$total = (int)db_val(
    "SELECT COUNT(*) FROM bookings b
     JOIN customer_profiles cp ON cp.id = b.customer_id
     JOIN rooms r ON r.id = b.room_id
     WHERE $whereSql",
    $params
);
$p = paginate($total, $perPage, $page);

$bookings = db_all(
    "SELECT b.*, r.code AS room_code, cp.full_name AS customer_name, cp.phone AS customer_phone
     FROM bookings b
     JOIN customer_profiles cp ON cp.id = b.customer_id
     JOIN rooms r ON r.id = b.room_id
     WHERE $whereSql
     ORDER BY b.scheduled_start DESC
     LIMIT {$p['per_page']} OFFSET {$p['offset']}",
    $params
);

// --- Single booking detail + actions --------------------------------------
$bookingId = (int)($_GET['id'] ?? 0);
$booking = null;
$history = [];
$payments = [];

if ($bookingId > 0) {
    $booking = db_row(
        'SELECT b.*, r.code AS room_code, r.name AS room_name, rc.name AS category_name, rc.hourly_rate, rc.extension_rate,
                cp.full_name AS customer_name, cp.phone AS customer_phone, cp.email AS customer_email
         FROM bookings b
         JOIN rooms r ON r.id = b.room_id
         JOIN room_categories rc ON rc.id = b.category_id
         JOIN customer_profiles cp ON cp.id = b.customer_id
         WHERE b.id = ?',
        [$bookingId]
    );
    if ($booking) {
        $history = db_all('SELECT * FROM booking_history WHERE booking_id = ? ORDER BY created_at DESC', [$bookingId]);
        $payments = db_all('SELECT * FROM booking_payments WHERE booking_id = ? ORDER BY created_at DESC', [$bookingId]);
    }
}

csrf_require();

// --- Actions ---------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string)($_POST['action'] ?? '');
    $id = (int)($_POST['booking_id'] ?? 0);

    if ($id <= 0) {
        $errors[] = 'Invalid booking.';
    } else {
        $b = db_row('SELECT * FROM bookings WHERE id = ?', [$id]);
        if (!$b) {
            $errors[] = 'Booking not found.';
        } else {
            $pdo = db();
            $pdo->beginTransaction();
            try {
                switch ($action) {
                    case 'confirm':
                        if ($b['status'] !== 'pending') throw new RuntimeException('Only pending bookings can be confirmed.');
                        // Check deposit requirement
                        if ((int)(setting('require_deposit_before_confirm') ?? 1) === 1) {
                            $depositPaid = (float)db_val(
                                "SELECT COALESCE(SUM(CASE WHEN type='refund' THEN -amount ELSE amount END),0)
                                 FROM booking_payments WHERE booking_id = ? AND type IN ('deposit','refund')",
                                [$id]
                            );
                            if ($depositPaid < (float)$b['deposit_required']) {
                                throw new RuntimeException('Deposit of ' . money($b['deposit_required']) . ' must be recorded before confirming. Recorded: ' . money($depositPaid));
                            }
                        }
                        db_exec("UPDATE bookings SET status = 'confirmed', confirmed_by = ?, confirmed_at = ? WHERE id = ?",
                            [$user['id'], now_datetime(), $id]);
                        db_insert("INSERT INTO booking_history (booking_id, status, note, changed_by) VALUES (?, 'confirmed', 'Reservation confirmed at front desk.', ?)", [$id, $user['id']]);
                        audit_log('BOOKING_CONFIRMED', 'booking', $b['reference']);
                        $success[] = "Booking {$b['reference']} confirmed.";
                        break;

                    case 'checkin':
                        if (!in_array($b['status'], ['confirmed'], true)) throw new RuntimeException('Only confirmed bookings can be checked in.');
                        db_exec("UPDATE bookings SET status = 'checked_in', checked_in_at = ? WHERE id = ?", [now_datetime(), $id]);
                        db_insert("INSERT INTO booking_history (booking_id, status, note, changed_by) VALUES (?, 'checked_in', 'Customer checked in.', ?)", [$id, $user['id']]);
                        // Update room status
                        db_exec("UPDATE rooms SET status = 'occupied' WHERE id = ?", [$b['room_id']]);
                        audit_log('BOOKING_CHECKED_IN', 'booking', $b['reference']);
                        $success[] = "Booking {$b['reference']} checked in.";
                        break;

                    case 'start_session':
                        if (!in_array($b['status'], ['checked_in', 'confirmed'], true)) throw new RuntimeException('Booking must be checked in before starting a session.');
                        $existingSession = db_val("SELECT id FROM room_sessions WHERE booking_id = ? AND status = 'active'", [$id]);
                        if ($existingSession) throw new RuntimeException('An active session already exists for this booking.');
                        db_exec("UPDATE bookings SET status = 'in_session' WHERE id = ?", [$id]);
                        db_insert(
                            "INSERT INTO room_sessions (booking_id, room_id, started_at, scheduled_end_at, opened_by)
                             VALUES (?, ?, ?, ?, ?)",
                            [$id, $b['room_id'], now_datetime(), $b['scheduled_end'], $user['id']]
                        );
                        db_insert("INSERT INTO booking_history (booking_id, status, note, changed_by) VALUES (?, 'in_session', 'Room session started.', ?)", [$id, $user['id']]);
                        db_exec("UPDATE rooms SET status = 'occupied' WHERE id = ?", [$b['room_id']]);
                        audit_log('SESSION_STARTED', 'booking', $b['reference']);
                        $success[] = "Session started for {$b['reference']}.";
                        break;

                    case 'cancel':
                        if (!in_array($b['status'], ['pending', 'confirmed'], true)) throw new RuntimeException('This booking cannot be cancelled.');
                        $reason = trim((string)($_POST['cancel_reason'] ?? '')) ?: 'Cancelled by staff.';
                        db_exec("UPDATE bookings SET status = 'cancelled', cancelled_at = ?, cancel_reason = ? WHERE id = ?", [now_datetime(), $reason, $id]);
                        db_insert("INSERT INTO booking_history (booking_id, status, note, changed_by) VALUES (?, 'cancelled', ?, ?)", [$id, $reason, $user['id']]);
                        db_exec("UPDATE rooms SET status = 'available' WHERE id = ? AND status = 'occupied'", [$b['room_id']]);
                        audit_log('BOOKING_CANCELLED', 'booking', $b['reference'], $reason);
                        $success[] = "Booking {$b['reference']} cancelled.";
                        break;

                    case 'record_deposit':
                        $amount = (float)($_POST['amount'] ?? 0);
                        $method = (string)($_POST['method'] ?? 'cash');
                        if ($amount <= 0) throw new InvalidArgumentException('Invalid deposit amount.');
                        if (!in_array($method, ['cash','gcash','card','bank'], true)) throw new InvalidArgumentException('Invalid payment method.');
                        record_deposit($id, $amount, $method, $user['id']);
                        $success[] = 'Deposit recorded: ' . money($amount) . '.';
                        break;

                    default:
                        $errors[] = 'Unknown action.';
                }
                $pdo->commit();
            } catch (Throwable $e) {
                $pdo->rollBack();
                $errors[] = $e->getMessage();
            }
        }
    }

    // Refresh booking detail after action
    if ($bookingId > 0) {
        $booking = db_row('SELECT b.*, r.code AS room_code, r.name AS room_name, rc.name AS category_name, rc.hourly_rate, rc.extension_rate, cp.full_name AS customer_name, cp.phone AS customer_phone, cp.email AS customer_email FROM bookings b JOIN rooms r ON r.id = b.room_id JOIN room_categories rc ON rc.id = b.category_id JOIN customer_profiles cp ON cp.id = b.customer_id WHERE b.id = ?', [$bookingId]);
        if ($booking) {
            $history = db_all('SELECT * FROM booking_history WHERE booking_id = ? ORDER BY created_at DESC', [$bookingId]);
            $payments = db_all('SELECT * FROM booking_payments WHERE booking_id = ? ORDER BY created_at DESC', [$bookingId]);
        }
    }
}

require dirname(__DIR__) . '/includes/header.php';
?>

<h1>Booking Management</h1>

<?php foreach ($errors as $err): ?><div class="flash flash-error"><?= e($err) ?></div><?php endforeach; ?>
<?php foreach ($success as $msg): ?><div class="flash flash-success"><?= e($msg) ?></div><?php endforeach; ?>

<?php if ($booking): ?>
  <!-- ============ BOOKING DETAIL ============ -->
  <div class="panel">
    <div class="flex-between">
      <h2><?= e($booking['reference']) ?> — <?= e($booking['customer_name']) ?></h2>
      <a href="<?= e(STAFF_URL) ?>/bookings.php" class="btn btn-small">← Back to List</a>
    </div>
    <table>
      <tr><th>Room</th><td><?= e($booking['room_code']) ?> — <?= e($booking['room_name']) ?></td></tr>
      <tr><th>Category</th><td><?= e($booking['category_name']) ?> (<?= money($booking['hourly_rate']) ?>/hr)</td></tr>
      <tr><th>Contact</th><td><?= e($booking['customer_phone']) ?> · <?= e($booking['customer_email'] ?? '') ?></td></tr>
      <tr><th>Guests</th><td><?= e($booking['guests']) ?></td></tr>
      <tr><th>Schedule</th><td><?= e(fmt_datetime($booking['scheduled_start'])) ?> → <?= e(fmt_datetime($booking['scheduled_end'])) ?></td></tr>
      <tr><th>Status</th><td><span class="badge badge-info"><?= e(ucfirst(str_replace('_', ' ', $booking['status']))) ?></span></td></tr>
      <tr><th>Deposit</th><td>Required: <?= money($booking['deposit_required']) ?></td></tr>
      <?php if ($booking['notes']): ?><tr><th>Notes</th><td><?= e($booking['notes']) ?></td></tr><?php endif; ?>
    </table>
  </div>

  <div class="grid grid-2">
    <div class="panel">
      <h2>Actions</h2>
      <div class="btn-row">
        <?php if ($booking['status'] === 'pending'): ?>
          <form method="post" style="display:inline">
            <?= csrf_field() ?><input type="hidden" name="booking_id" value="<?= $booking['id'] ?>">
            <button type="submit" name="action" value="confirm" class="btn btn-success">Confirm Booking</button>
          </form>
        <?php endif; ?>
        <?php if ($booking['status'] === 'confirmed'): ?>
          <form method="post" style="display:inline">
            <?= csrf_field() ?><input type="hidden" name="booking_id" value="<?= $booking['id'] ?>">
            <button type="submit" name="action" value="checkin" class="btn btn-success">Check In</button>
          </form>
        <?php endif; ?>
        <?php if (in_array($booking['status'], ['confirmed', 'checked_in'], true)): ?>
          <form method="post" style="display:inline">
            <?= csrf_field() ?><input type="hidden" name="booking_id" value="<?= $booking['id'] ?>">
            <button type="submit" name="action" value="start_session" class="btn btn-primary">Start Session</button>
          </form>
        <?php endif; ?>
        <?php if (in_array($booking['status'], ['pending', 'confirmed'], true)): ?>
          <a href="<?= e(STAFF_URL) ?>/billing.php?booking=<?= $booking['id'] ?>" class="btn btn-warning">Billing / Invoice</a>
        <?php endif; ?>
      </div>

      <?php if (in_array($booking['status'], ['pending', 'confirmed'], true)): ?>
      <hr style="border-color: var(--border); margin: 1rem 0;">
      <h3>Record Deposit</h3>
      <form method="post" class="form-row">
        <?= csrf_field() ?><input type="hidden" name="booking_id" value="<?= $booking['id'] ?>">
        <div class="form-group">
          <label>Amount</label>
          <input type="number" name="amount" step="0.01" min="0.01" value="<?= e($booking['deposit_required']) ?>" required>
        </div>
        <div class="form-group">
          <label>Method</label>
          <select name="method">
            <option value="cash">Cash</option><option value="gcash">GCash</option>
            <option value="card">Card</option><option value="bank">Bank</option>
          </select>
        </div>
        <div class="form-group" style="align-self:end">
          <button type="submit" name="action" value="record_deposit" class="btn">Record Deposit</button>
        </div>
      </form>
      <h3 class="mt-2">Cancel Booking</h3>
      <form method="post" onsubmit="return confirm('Cancel this booking?');">
        <?= csrf_field() ?><input type="hidden" name="booking_id" value="<?= $booking['id'] ?>">
        <div class="form-group">
          <input type="text" name="cancel_reason" placeholder="Cancellation reason" maxlength="255">
        </div>
        <button type="submit" name="action" value="cancel" class="btn btn-danger btn-small">Cancel Booking</button>
      </form>
      <?php endif; ?>
    </div>

    <div class="panel">
      <h2>Payments</h2>
      <?php if (!$payments): ?><p class="text-muted">No payments recorded.</p><?php else: ?>
      <table>
        <thead><tr><th>Date</th><th>Type</th><th>Method</th><th>Amount</th><th>Ref</th></tr></thead>
        <tbody>
          <?php foreach ($payments as $p): ?>
          <tr>
            <td class="small"><?= e(fmt_datetime($p['created_at'])) ?></td>
            <td><?= e(ucfirst($p['type'])) ?></td>
            <td><?= e(ucfirst($p['method'])) ?></td>
            <td><?= $p['type'] === 'refund' ? '−' : '' ?><?= money($p['amount']) ?></td>
            <td class="small"><?= e($p['reference'] ?? '') ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <?php endif; ?>
    </div>
  </div>

  <div class="panel">
    <h2>History</h2>
    <table>
      <tbody>
        <?php foreach ($history as $h): ?>
        <tr>
          <td class="small text-muted" style="width:150px"><?= e(fmt_datetime($h['created_at'])) ?></td>
          <td><span class="badge badge-info"><?= e(ucfirst(str_replace('_', ' ', $h['status']))) ?></span></td>
          <td class="small"><?= e($h['note'] ?? '') ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

<?php else: ?>
  <!-- ============ LIST ============ -->
  <div class="panel no-print">
    <form method="get" class="form-row">
      <div class="form-group">
        <label>Search</label>
        <input type="text" name="q" value="<?= e($search) ?>" placeholder="Ref, name, phone, room…">
      </div>
      <div class="form-group">
        <label>Status</label>
        <select name="status">
          <option value="">All</option>
          <?php foreach (['pending','confirmed','checked_in','in_session','completed','cancelled'] as $st): ?>
          <option value="<?= $st ?>" <?= $statusFilter === $st ? 'selected' : '' ?>><?= e(ucfirst(str_replace('_', ' ', $st))) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label>Date</label>
        <input type="date" name="date" value="<?= e($dateFilter) ?>">
      </div>
      <div class="form-group" style="align-self:end">
        <button type="submit" class="btn">Filter</button>
        <a href="<?= e(STAFF_URL) ?>/bookings.php" class="btn">Clear</a>
      </div>
    </form>
  </div>

  <div class="panel table-wrap">
    <p class="small text-muted"><?= $total ?> booking(s) found.</p>
    <table>
      <thead>
        <tr><th>Ref</th><th>Customer</th><th>Room</th><th>Schedule</th><th>Status</th><th>Deposit</th><th></th></tr>
      </thead>
      <tbody>
        <?php foreach ($bookings as $b): ?>
        <tr>
          <td><strong><?= e($b['reference']) ?></strong></td>
          <td><?= e($b['customer_name']) ?><br><span class="small text-muted"><?= e($b['customer_phone']) ?></span></td>
          <td><?= e($b['room_code']) ?></td>
          <td class="small"><?= e(fmt_datetime($b['scheduled_start'])) ?><br>→ <?= e(fmt_time($b['scheduled_end'])) ?></td>
          <td><span class="badge badge-<?= $b['status'] === 'completed' ? 'ok' : ($b['status'] === 'cancelled' ? 'bad' : ($b['status'] === 'in_session' ? 'active' : 'info')) ?>"><?= e(ucfirst(str_replace('_', ' ', $b['status']))) ?></span></td>
          <td class="small"><?= money($b['deposit_required']) ?></td>
          <td><a href="<?= e(STAFF_URL) ?>/bookings.php?id=<?= (int)$b['id'] ?>" class="btn btn-small">Open</a></td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$bookings): ?><tr><td colspan="7" class="text-muted">No bookings match your filters.</td></tr><?php endif; ?>
      </tbody>
    </table>

    <?php if ($p['total_pages'] > 1): ?>
    <div class="btn-row mt-2">
      <?php for ($i = 1; $i <= $p['total_pages']; $i++): ?>
        <a href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>" class="btn btn-small <?= $i === $p['page'] ? 'btn-primary' : '' ?>"><?= $i ?></a>
      <?php endfor; ?>
    </div>
    <?php endif; ?>
  </div>
<?php endif; ?>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
