<?php
/**
 * KTV RUSH — Manager Maintenance Management
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/csrf.php';

start_secure_session();

$user = require_role(ROLE_ADMIN, ROLE_STAFF);

$PAGE_TITLE = 'Maintenance';
$errors = [];
$success = [];

csrf_require();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string)($_POST['action'] ?? '');
    try {
        switch ($action) {
            case 'report':
                $roomId = (int)($_POST['room_id'] ?? 0);
                $reason = trim((string)($_POST['reason'] ?? ''));
                if ($roomId <= 0 || $reason === '') throw new InvalidArgumentException('Room and reason are required.');
                db_insert(
                    "INSERT INTO room_maintenance (room_id, reason, status, reported_by) VALUES (?, ?, 'open', ?)",
                    [$roomId, $reason, $user['id']]
                );
                db_exec("UPDATE rooms SET status = 'maintenance' WHERE id = ?", [$roomId]);
                audit_log('ROOM_MAINTENANCE_OPENED', 'room', (string)$roomId, $reason);
                $success[] = 'Maintenance report filed. Room marked as under maintenance.';
                break;

            case 'resolve':
                $id = (int)($_POST['maintenance_id'] ?? 0);
                $notes = trim((string)($_POST['notes'] ?? '')) ?: null;
                $m = db_row('SELECT * FROM room_maintenance WHERE id = ? AND status = \'open\'', [$id]);
                if (!$m) throw new RuntimeException('Open maintenance record not found.');
                db_exec(
                    "UPDATE room_maintenance SET status = 'resolved', resolved_by = ?, resolved_at = ?, notes = ? WHERE id = ?",
                    [$user['id'], now_datetime(), $notes, $id]
                );
                // Only set room to available if no other open maintenance
                $openCount = (int)db_val("SELECT COUNT(*) FROM room_maintenance WHERE room_id = ? AND status = 'open'", [$m['room_id']]);
                if ($openCount === 0) {
                    db_exec("UPDATE rooms SET status = 'available' WHERE id = ? AND status = 'maintenance'", [$m['room_id']]);
                }
                audit_log('ROOM_MAINTENANCE_RESOLVED', 'room', (string)$m['room_id']);
                $success[] = 'Maintenance marked as resolved.';
                break;

            default:
                $errors[] = 'Unknown action.';
        }
    } catch (Throwable $e) {
        $errors[] = $e->getMessage();
    }
}

$openRecords = db_all(
    "SELECT m.*, r.code AS room_code, r.name AS room_name, u.full_name AS reporter_name
     FROM room_maintenance m
     JOIN rooms r ON r.id = m.room_id
     LEFT JOIN users u ON u.id = m.reported_by
     WHERE m.status = 'open' ORDER BY m.started_at DESC"
);
$history = db_all(
    "SELECT m.*, r.code AS room_code, u.full_name AS resolver_name
     FROM room_maintenance m
     JOIN rooms r ON r.id = m.room_id
     LEFT JOIN users u ON u.id = m.resolved_by
     WHERE m.status = 'resolved' ORDER BY m.resolved_at DESC LIMIT 20"
);
$rooms = db_all("SELECT id, code, name FROM rooms WHERE is_active = 1 ORDER BY code");

require dirname(__DIR__) . '/includes/header.php';
?>

<h1>Room Maintenance</h1>

<?php foreach ($errors as $err): ?><div class="flash flash-error"><?= e($err) ?></div><?php endforeach; ?>
<?php foreach ($success as $msg): ?><div class="flash flash-success"><?= e($msg) ?></div><?php endforeach; ?>

<div class="grid grid-2">
  <div class="panel">
    <h2>Report New Issue</h2>
    <form method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="report">
      <div class="form-group">
        <label>Room *</label>
        <select name="room_id" required>
          <option value="">— Select room —</option>
          <?php foreach ($rooms as $r): ?>
          <option value="<?= (int)$r['id'] ?>"><?= e($r['code']) ?> — <?= e($r['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label>Reason / Description *</label>
        <textarea name="reason" required maxlength="255" placeholder="Describe the issue…"></textarea>
      </div>
      <button type="submit" class="btn btn-warning">File Maintenance Report</button>
    </form>
  </div>

  <div class="panel">
    <h2>Open Issues (<?= count($openRecords) ?>)</h2>
    <?php if (!$openRecords): ?><p class="text-muted">No open maintenance issues.</p><?php else: ?>
      <?php foreach ($openRecords as $m): ?>
      <div style="border:1px solid var(--border); padding:0.75rem; margin-bottom:0.75rem;">
        <div class="flex-between">
          <strong><?= e($m['room_code']) ?></strong>
          <span class="small text-muted"><?= e(fmt_datetime($m['started_at'])) ?></span>
        </div>
        <p class="small"><?= e($m['reason']) ?></p>
        <p class="small text-muted">Reported by <?= e($m['reporter_name'] ?? '—') ?></p>
        <form method="post" style="margin-top:0.5rem">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="resolve">
          <input type="hidden" name="maintenance_id" value="<?= (int)$m['id'] ?>">
          <div class="form-row">
            <input type="text" name="notes" placeholder="Resolution notes (optional)" maxlength="255">
            <button type="submit" class="btn btn-small btn-success">Mark Resolved</button>
          </div>
        </form>
      </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
</div>

<div class="panel table-wrap">
  <h2>Resolution History</h2>
  <table>
    <thead><tr><th>Room</th><th>Reason</th><th>Reported</th><th>Resolved</th><th>Resolved By</th><th>Notes</th></tr></thead>
    <tbody>
      <?php foreach ($history as $m): ?>
      <tr>
        <td><?= e($m['room_code']) ?></td>
        <td class="small"><?= e($m['reason']) ?></td>
        <td class="small"><?= e(fmt_datetime($m['started_at'])) ?></td>
        <td class="small"><?= e(fmt_datetime($m['resolved_at'])) ?></td>
        <td><?= e($m['resolver_name'] ?? '—') ?></td>
        <td class="small"><?= e($m['notes'] ?? '—') ?></td>
      </tr>
      <?php endforeach; ?>
      <?php if (!$history): ?><tr><td colspan="6" class="text-muted">No resolved maintenance records.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
