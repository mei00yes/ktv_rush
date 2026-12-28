<?php
/**
 * KTV RUSH — Manager Room Management
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/csrf.php';

start_secure_session();

$user = require_role(ROLE_ADMIN);

$PAGE_TITLE = 'Room Management';
$errors = [];
$success = [];

csrf_require();

// --- Actions ---------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string)($_POST['action'] ?? '');

    try {
        switch ($action) {
            case 'save_room':
                $id = (int)($_POST['room_id'] ?? 0);
                $code = trim((string)($_POST['code'] ?? ''));
                $name = trim((string)($_POST['name'] ?? ''));
                $categoryId = (int)($_POST['category_id'] ?? 0);
                $floor = trim((string)($_POST['floor'] ?? '2F'));
                $status = (string)($_POST['status'] ?? 'available');
                $notes = trim((string)($_POST['notes'] ?? '')) ?: null;
                $isActive = isset($_POST['is_active']) ? 1 : 0;
                $amenityIds = array_map('intval', (array)($_POST['amenities'] ?? []));

                if ($code === '' || $name === '' || $categoryId <= 0) {
                    throw new InvalidArgumentException('Code, name, and category are required.');
                }
                if (!in_array($status, ['available','occupied','cleaning','maintenance'], true)) {
                    throw new InvalidArgumentException('Invalid room status.');
                }

                $pdo = db();
                $pdo->beginTransaction();

                if ($id > 0) {
                    // Prevent deactivating a room with future bookings
                    if ($isActive === 0) {
                        $futureCount = (int)db_val(
                            "SELECT COUNT(*) FROM bookings WHERE room_id = ? AND status IN ('pending','confirmed','checked_in','in_session') AND scheduled_end > NOW()",
                            [$id]
                        );
                        if ($futureCount > 0) {
                            throw new RuntimeException("Cannot deactivate: {$futureCount} active/upcoming booking(s) exist for this room.");
                        }
                    }
                    db_exec(
                        'UPDATE rooms SET code = ?, name = ?, category_id = ?, floor = ?, status = ?, notes = ?, is_active = ? WHERE id = ?',
                        [$code, $name, $categoryId, $floor, $status, $notes, $isActive, $id]
                    );
                    $success[] = "Room {$code} updated.";
                } else {
                    $id = (int)db_insert(
                        'INSERT INTO rooms (code, name, category_id, floor, status, notes, is_active) VALUES (?, ?, ?, ?, ?, ?, ?)',
                        [$code, $name, $categoryId, $floor, $status, $notes, $isActive]
                    );
                    $success[] = "Room {$code} created.";
                }

                // Update amenities
                db_exec('DELETE FROM room_amenities WHERE room_id = ?', [$id]);
                foreach ($amenityIds as $amenityId) {
                    db_insert('INSERT INTO room_amenities (room_id, amenity_id) VALUES (?, ?)', [$id, $amenityId]);
                }

                $pdo->commit();
                audit_log('ROOM_SAVED', 'room', $code);
                redirect(MANAGER_URL . '/rooms.php');
                break;

            case 'set_status':
                $id = (int)($_POST['room_id'] ?? 0);
                $status = (string)($_POST['status'] ?? '');
                if (!in_array($status, ['available','occupied','cleaning','maintenance'], true)) {
                    throw new InvalidArgumentException('Invalid status.');
                }
                db_exec('UPDATE rooms SET status = ? WHERE id = ?', [$status, $id]);
                $success[] = 'Room status updated.';
                break;

            default:
                $errors[] = 'Unknown action.';
        }
    } catch (Throwable $e) {
        if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
        $errors[] = $e->getMessage();
    }
}

// --- Data ------------------------------------------------------------------
$rooms = db_all(
    'SELECT r.*, rc.name AS category_name, rc.hourly_rate, rc.capacity,
            (SELECT COUNT(*) FROM bookings b WHERE b.room_id = r.id AND b.status IN (\'pending\',\'confirmed\',\'checked_in\',\'in_session\') AND b.scheduled_end > NOW()) AS active_bookings
     FROM rooms r JOIN room_categories rc ON rc.id = r.category_id
     ORDER BY r.code'
);

$categories = db_all('SELECT * FROM room_categories WHERE is_active = 1 ORDER BY hourly_rate');
$amenities = db_all('SELECT * FROM amenities ORDER BY name');

$editRoom = null;
$editAmenities = [];
$editId = (int)($_GET['edit'] ?? 0);
if ($editId > 0) {
    $editRoom = db_row('SELECT * FROM rooms WHERE id = ?', [$editId]);
    if ($editRoom) {
        $editAmenities = array_column(db_all('SELECT amenity_id FROM room_amenities WHERE room_id = ?', [$editId]), 'amenity_id');
    }
}

require dirname(__DIR__) . '/includes/header.php';
?>

<div class="flex-between">
  <h1>Room Management</h1>
  <a href="<?= e(MANAGER_URL) ?>/rooms.php?new=1" class="btn btn-primary">+ Add Room</a>
</div>

<?php foreach ($errors as $err): ?><div class="flash flash-error"><?= e($err) ?></div><?php endforeach; ?>
<?php foreach ($success as $msg): ?><div class="flash flash-success"><?= e($msg) ?></div><?php endforeach; ?>

<?php if (isset($_GET['new']) || $editRoom): ?>
<div class="panel">
  <h2><?= $editRoom ? 'Edit Room ' . e($editRoom['code']) : 'Add New Room' ?></h2>
  <form method="post">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="save_room">
    <input type="hidden" name="room_id" value="<?= (int)($editRoom['id'] ?? 0) ?>">
    <div class="form-row">
      <div class="form-group">
        <label>Room Code *</label>
        <input type="text" name="code" value="<?= e($editRoom['code'] ?? '') ?>" placeholder="e.g. STD-5" required maxlength="20">
      </div>
      <div class="form-group">
        <label>Room Name *</label>
        <input type="text" name="name" value="<?= e($editRoom['name'] ?? '') ?>" required maxlength="80">
      </div>
      <div class="form-group">
        <label>Category *</label>
        <select name="category_id" required>
          <?php foreach ($categories as $cat): ?>
          <option value="<?= (int)$cat['id'] ?>" <?= ($editRoom['category_id'] ?? 0) == $cat['id'] ? 'selected' : '' ?>><?= e($cat['name']) ?> (<?= money($cat['hourly_rate']) ?>/hr)</option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label>Floor</label>
        <input type="text" name="floor" value="<?= e($editRoom['floor'] ?? '2F') ?>" maxlength="10">
      </div>
      <div class="form-group">
        <label>Status</label>
        <select name="status">
          <?php foreach (['available','occupied','cleaning','maintenance'] as $st): ?>
          <option value="<?= $st ?>" <?= ($editRoom['status'] ?? 'available') === $st ? 'selected' : '' ?>><?= e(ucfirst($st)) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group checkbox-row" style="align-self:end">
        <input type="checkbox" id="is_active" name="is_active" value="1" <?= ($editRoom['is_active'] ?? 1) ? 'checked' : '' ?>>
        <label for="is_active" style="margin:0">Active (listed for booking)</label>
      </div>
    </div>
    <div class="form-group">
      <label>Amenities</label>
      <div class="btn-row">
        <?php foreach ($amenities as $amenity): ?>
        <label class="amenity-tag" style="cursor:pointer">
          <input type="checkbox" name="amenities[]" value="<?= (int)$amenity['id'] ?>" <?= in_array($amenity['id'], $editAmenities) ? 'checked' : '' ?> style="width:auto;margin-right:4px">
          <?= e($amenity['name']) ?>
        </label>
        <?php endforeach; ?>
      </div>
    </div>
    <div class="form-group">
      <label>Notes</label>
      <input type="text" name="notes" value="<?= e($editRoom['notes'] ?? '') ?>" maxlength="255">
    </div>
    <div class="btn-row">
      <button type="submit" class="btn btn-primary">Save Room</button>
      <a href="<?= e(MANAGER_URL) ?>/rooms.php" class="btn">Cancel</a>
    </div>
  </form>
</div>
<?php endif; ?>

<div class="panel table-wrap">
  <table>
    <thead>
      <tr><th>Code</th><th>Name</th><th>Category</th><th>Floor</th><th>Rate</th><th>Status</th><th>Active Bookings</th><th>Active</th><th></th></tr>
    </thead>
    <tbody>
      <?php foreach ($rooms as $room): ?>
      <tr>
        <td><strong><?= e($room['code']) ?></strong></td>
        <td><?= e($room['name']) ?></td>
        <td><?= e($room['category_name']) ?></td>
        <td><?= e($room['floor']) ?></td>
        <td><?= money($room['hourly_rate']) ?></td>
        <td>
          <form method="post" style="display:inline">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="set_status">
            <input type="hidden" name="room_id" value="<?= (int)$room['id'] ?>">
            <select name="status" onchange="this.form.submit()" style="padding:2px 4px;font-size:0.8rem;width:auto">
              <?php foreach (['available','occupied','cleaning','maintenance'] as $st): ?>
              <option value="<?= $st ?>" <?= $room['status'] === $st ? 'selected' : '' ?>><?= e(ucfirst($st)) ?></option>
              <?php endforeach; ?>
            </select>
          </form>
        </td>
        <td><?= (int)$room['active_bookings'] > 0 ? '<span class="text-warning">' . (int)$room['active_bookings'] . '</span>' : '0' ?></td>
        <td><?= $room['is_active'] ? '<span class="text-success">Yes</span>' : '<span class="text-error">No</span>' ?></td>
        <td><a href="<?= e(MANAGER_URL) ?>/rooms.php?edit=<?= (int)$room['id'] ?>" class="btn btn-small">Edit</a></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
