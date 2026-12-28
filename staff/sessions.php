<?php
/**
 * KTV RUSH — Staff Session Management
 * View active sessions, process extensions, check out.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/csrf.php';
require_once dirname(__DIR__) . '/includes/booking_functions.php';
require_once dirname(__DIR__) . '/includes/billing_functions.php';

start_secure_session();

$user = require_role(ROLE_STAFF, ROLE_ADMIN);

$PAGE_TITLE = 'Session Management';
$errors = [];
$success = [];

csrf_require();

// --- Actions ---------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string)($_POST['action'] ?? '');
    $sessionId = (int)($_POST['session_id'] ?? 0);

    $session = $sessionId > 0 ? db_row('SELECT * FROM room_sessions WHERE id = ?', [$sessionId]) : null;

    if (!$session) {
        $errors[] = 'Session not found.';
    } else {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            switch ($action) {
                case 'extend':
                    if ($session['status'] !== 'active') throw new RuntimeException('Session is not active.');
                    $minutes = (int)($_POST['minutes'] ?? 0);
                    $rateRow = extension_price((int)db_val('SELECT category_id FROM bookings WHERE id = ?', [$session['booking_id']]), $minutes);
                    if (!$rateRow) throw new InvalidArgumentException('Invalid extension duration for this room category.');
                    $amount = (float)$rateRow['price'];

                    db_insert(
                        'INSERT INTO session_extensions (session_id, minutes, amount, note, approved_by)
                         VALUES (?, ?, ?, ?, ?)',
                        [$sessionId, $minutes, $amount, trim((string)($_POST['note'] ?? '')) ?: "Extension {$minutes} min", $user['id']]
                    );
                    // Extend scheduled end
                    db_exec(
                        'UPDATE room_sessions SET scheduled_end_at = DATE_ADD(scheduled_end_at, INTERVAL ? MINUTE) WHERE id = ?',
                        [$minutes, $sessionId]
                    );
                    // Also extend the booking end
                    db_exec(
                        'UPDATE bookings SET scheduled_end = DATE_ADD(scheduled_end, INTERVAL ? MINUTE) WHERE id = ?',
                        [$minutes, $session['booking_id']]
                    );
                    audit_log('SESSION_EXTENDED', 'session', (string)$sessionId, "+{$minutes} min, {$amount}");
                    $success[] = "Session extended by {$minutes} minutes (" . money($amount) . ').';
                    break;

                case 'checkout':
                    if ($session['status'] !== 'active') throw new RuntimeException('Session is not active.');
                    $endedAt = now_datetime();
                    db_exec(
                        "UPDATE room_sessions SET status = 'ended', ended_at = ?, closed_by = ? WHERE id = ?",
                        [$endedAt, $user['id'], $sessionId]
                    );
                    db_exec("UPDATE bookings SET status = 'completed', completed_at = ? WHERE id = ?", [$endedAt, $session['booking_id']]);
                    db_insert(
                        "INSERT INTO booking_history (booking_id, status, note, changed_by)
                         VALUES (?, 'completed', 'Checked out. Awaiting invoice.', ?)",
                        [$session['booking_id'], $user['id']]
                    );
                    db_exec("UPDATE rooms SET status = 'cleaning' WHERE id = ?", [$session['room_id']]);
                    audit_log('SESSION_ENDED', 'session', (string)$sessionId);
                    $success[] = 'Session checked out. Generate the invoice from the Billing page.';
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

// --- Data ------------------------------------------------------------------
$activeSessions = db_all(
    "SELECT rs.*, b.reference, b.status AS booking_status, b.category_id,
            r.code AS room_code, r.name AS room_name,
            cp.full_name AS customer_name, cp.phone AS customer_phone,
            rc.extension_rate, rc.hourly_rate,
            (SELECT COALESCE(SUM(minutes),0) FROM session_extensions se WHERE se.session_id = rs.id) AS extended_minutes,
            (SELECT COALESCE(SUM(amount),0) FROM session_extensions se WHERE se.session_id = rs.id) AS extended_amount
     FROM room_sessions rs
     JOIN bookings b ON b.id = rs.booking_id
     JOIN rooms r ON r.id = rs.room_id
     JOIN room_categories rc ON rc.id = b.category_id
     JOIN customer_profiles cp ON cp.id = b.customer_id
     WHERE rs.status = 'active'
     ORDER BY rs.started_at"
);

$recentEnded = db_all(
    "SELECT rs.*, b.reference, r.code AS room_code, cp.full_name AS customer_name
     FROM room_sessions rs
     JOIN bookings b ON b.id = rs.booking_id
     JOIN rooms r ON r.id = rs.room_id
     JOIN customer_profiles cp ON cp.id = b.customer_id
     WHERE rs.status = 'ended'
     ORDER BY rs.ended_at DESC LIMIT 15"
);

// Available extension options for display
$extensionOptions = db_all('SELECT * FROM session_rates WHERE is_active = 1 ORDER BY category_id, minutes');

$sessionId = (int)($_GET['id'] ?? 0);

require dirname(__DIR__) . '/includes/header.php';
?>

<h1>Session Management</h1>

<?php foreach ($errors as $err): ?><div class="flash flash-error"><?= e($err) ?></div><?php endforeach; ?>
<?php foreach ($success as $msg): ?><div class="flash flash-success"><?= e($msg) ?></div><?php endforeach; ?>

<h2>Active Sessions (<?= count($activeSessions) ?>)</h2>
<?php if (!$activeSessions): ?>
  <div class="panel"><p class="text-muted">No active sessions right now.</p></div>
<?php else: ?>
  <?php foreach ($activeSessions as $s): ?>
  <div class="panel" id="session-<?= (int)$s['id'] ?>">
    <div class="flex-between">
      <h3><?= e($s['room_code']) ?> — <?= e($s['customer_name']) ?> <span class="small text-muted">(<?= e($s['reference']) ?>)</span></h3>
      <span class="badge badge-active">LIVE</span>
    </div>
    <table>
      <tr><th>Started</th><td><?= e(fmt_datetime($s['started_at'])) ?></td>
          <th>Scheduled End</th><td><?= e(fmt_datetime($s['scheduled_end_at'])) ?></td></tr>
      <tr><th>Phone</th><td><?= e($s['customer_phone']) ?></td>
          <th>Extended</th><td>+<?= e($s['extended_minutes']) ?> min <?= $s['extended_amount'] > 0 ? '(' . money($s['extended_amount']) . ')' : '' ?></td></tr>
    </table>

    <div class="grid grid-2 mt-2">
      <div>
        <h3>Extend Session</h3>
        <form method="post" class="form-row">
          <?= csrf_field() ?>
          <input type="hidden" name="session_id" value="<?= (int)$s['id'] ?>">
          <div class="form-group">
            <label>Duration</label>
            <select name="minutes">
              <?php
                $catRates = array_filter($extensionOptions, fn($r) => (int)$r['category_id'] === (int)$s['category_id']);
                foreach ($catRates as $rate):
              ?>
              <option value="<?= (int)$rate['minutes'] ?>"><?= e($rate['label']) ?> — <?= money($rate['price']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label>Note</label>
            <input type="text" name="note" maxlength="255" placeholder="Optional note">
          </div>
          <div class="form-group" style="align-self:end">
            <button type="submit" name="action" value="extend" class="btn btn-warning">Extend</button>
          </div>
        </form>
      </div>
      <div>
        <h3>Check Out</h3>
        <p class="small text-muted">Ending the session will mark the booking completed and free the room for cleaning. Generate the invoice afterward.</p>
        <form method="post" onsubmit="return confirm('Check out this session? Overtime will be calculated on the invoice.');">
          <?= csrf_field() ?>
          <input type="hidden" name="session_id" value="<?= (int)$s['id'] ?>">
          <button type="submit" name="action" value="checkout" class="btn btn-danger">Check Out & End Session</button>
        </form>
        <a href="<?= e(STAFF_URL) ?>/billing.php?booking=<?= (int)$s['booking_id'] ?>" class="btn mt-2">Go to Billing</a>
      </div>
    </div>
  </div>
  <?php endforeach; ?>
<?php endif; ?>

<h2 class="mt-3">Recent Sessions</h2>
<div class="panel table-wrap">
  <table>
    <thead><tr><th>Room</th><th>Booking</th><th>Customer</th><th>Started</th><th>Ended</th><th>Duration</th></tr></thead>
    <tbody>
      <?php foreach ($recentEnded as $s): ?>
      <tr>
        <td><?= e($s['room_code']) ?></td>
        <td><?= e($s['reference']) ?></td>
        <td><?= e($s['customer_name']) ?></td>
        <td class="small"><?= e(fmt_datetime($s['started_at'])) ?></td>
        <td class="small"><?= e(fmt_datetime($s['ended_at'])) ?></td>
        <td><?= e(round((strtotime($s['ended_at']) - strtotime($s['started_at'])) / 60, 0)) ?> min</td>
      </tr>
      <?php endforeach; ?>
      <?php if (!$recentEnded): ?><tr><td colspan="6" class="text-muted">No past sessions.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
