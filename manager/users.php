<?php
/**
 * KTV RUSH — Manager User Management
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/csrf.php';

start_secure_session();

$user = require_role(ROLE_ADMIN);

$PAGE_TITLE = 'User Management';
$errors = [];
$success = [];

csrf_require();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string)($_POST['action'] ?? '');
    try {
        switch ($action) {
            case 'save_user':
                $id = (int)($_POST['user_id'] ?? 0);
                $email = trim((string)($_POST['email'] ?? ''));
                $fullName = trim((string)($_POST['full_name'] ?? ''));
                $phone = trim((string)($_POST['phone'] ?? '')) ?: null;
                $roleId = (int)($_POST['role_id'] ?? 0);
                $isActive = isset($_POST['is_active']) ? 1 : 0;
                $password = (string)($_POST['password'] ?? '');

                if (!filter_var($email, FILTER_VALIDATE_EMAIL)) throw new InvalidArgumentException('Valid email required.');
                if ($fullName === '') throw new InvalidArgumentException('Full name required.');
                if ($roleId <= 0) throw new InvalidArgumentException('Role required.');
                if ($id === 0 && strlen($password) < 8) throw new InvalidArgumentException('Password must be at least 8 characters for new users.');
                if ($id > 0 && $password !== '' && strlen($password) < 8) throw new InvalidArgumentException('Password must be at least 8 characters.');

                if ($id > 0) {
                    if ($id === (int)$user['id'] && $isActive === 0) {
                        throw new RuntimeException('You cannot deactivate your own account.');
                    }
                    $sql = 'UPDATE users SET email = ?, full_name = ?, phone = ?, role_id = ?, is_active = ?';
                    $params = [$email, $fullName, $phone, $roleId, $isActive];
                    if ($password !== '') {
                        $sql .= ', password_hash = ?';
                        $params[] = password_hash($password, PASSWORD_BCRYPT);
                    }
                    $sql .= ' WHERE id = ?';
                    $params[] = $id;
                    db_exec($sql, $params);
                    $success[] = 'User updated.';
                } else {
                    $existing = db_val('SELECT id FROM users WHERE email = ?', [$email]);
                    if ($existing) throw new RuntimeException('Email already in use.');
                    db_insert(
                        'INSERT INTO users (email, password_hash, full_name, phone, role_id, is_active) VALUES (?, ?, ?, ?, ?, ?)',
                        [$email, password_hash($password, PASSWORD_BCRYPT), $fullName, $phone, $roleId, $isActive]
                    );
                    $success[] = 'User created.';
                }
                audit_log('USER_SAVED', 'user', $email);
                redirect(MANAGER_URL . '/users.php');
                break;

            case 'toggle_active':
                $id = (int)($_POST['user_id'] ?? 0);
                if ($id === (int)$user['id']) throw new RuntimeException('You cannot deactivate your own account.');
                db_exec('UPDATE users SET is_active = 1 - is_active WHERE id = ?', [$id]);
                $success[] = 'User status toggled.';
                break;

            default:
                $errors[] = 'Unknown action.';
        }
    } catch (Throwable $e) {
        $errors[] = $e->getMessage();
    }
}

$users = db_all(
    'SELECT u.*, r.code AS role_code, r.name AS role_name,
            sp.position, sp.employee_no
     FROM users u
     JOIN roles r ON r.id = u.role_id
     LEFT JOIN staff_profiles sp ON sp.user_id = u.id
     ORDER BY r.id, u.full_name'
);
$roles = db_all('SELECT * FROM roles ORDER BY id');

$editUser = null;
$editId = (int)($_GET['edit'] ?? 0);
if ($editId > 0) {
    $editUser = db_row('SELECT * FROM users WHERE id = ?', [$editId]);
}

require dirname(__DIR__) . '/includes/header.php';
?>

<div class="flex-between">
  <h1>User Management</h1>
  <a href="<?= e(MANAGER_URL) ?>/users.php?new=1" class="btn btn-primary">+ Add User</a>
</div>

<?php foreach ($errors as $err): ?><div class="flash flash-error"><?= e($err) ?></div><?php endforeach; ?>
<?php foreach ($success as $msg): ?><div class="flash flash-success"><?= e($msg) ?></div><?php endforeach; ?>

<?php if (isset($_GET['new']) || $editUser): ?>
<div class="panel">
  <h2><?= $editUser ? 'Edit User' : 'Add New User' ?></h2>
  <form method="post">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="save_user">
    <input type="hidden" name="user_id" value="<?= (int)($editUser['id'] ?? 0) ?>">
    <div class="form-row">
      <div class="form-group">
        <label>Full Name *</label>
        <input type="text" name="full_name" value="<?= e($editUser['full_name'] ?? '') ?>" required>
      </div>
      <div class="form-group">
        <label>Email *</label>
        <input type="email" name="email" value="<?= e($editUser['email'] ?? '') ?>" required>
      </div>
      <div class="form-group">
        <label>Phone</label>
        <input type="text" name="phone" value="<?= e($editUser['phone'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label>Role *</label>
        <select name="role_id" required>
          <?php foreach ($roles as $role): ?>
          <option value="<?= (int)$role['id'] ?>" <?= ($editUser['role_id'] ?? 0) == $role['id'] ? 'selected' : '' ?>><?= e($role['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label>Password <?= $editUser ? '(leave blank to keep)' : '*' ?></label>
        <input type="password" name="password" <?= $editUser ? '' : 'required' ?> minlength="8">
      </div>
      <div class="form-group checkbox-row" style="align-self:end">
        <input type="checkbox" id="is_active" name="is_active" value="1" <?= ($editUser['is_active'] ?? 1) ? 'checked' : '' ?>>
        <label for="is_active" style="margin:0">Active</label>
      </div>
    </div>
    <div class="btn-row">
      <button type="submit" class="btn btn-primary">Save User</button>
      <a href="<?= e(MANAGER_URL) ?>/users.php" class="btn">Cancel</a>
    </div>
  </form>
</div>
<?php endif; ?>

<div class="panel table-wrap">
  <table>
    <thead><tr><th>Name</th><th>Email</th><th>Phone</th><th>Role</th><th>Position</th><th>Last Login</th><th>Active</th><th></th></tr></thead>
    <tbody>
      <?php foreach ($users as $u): ?>
      <tr class="<?= !(int)$u['is_active'] ? 'text-error' : '' ?>">
        <td><strong><?= e($u['full_name']) ?></strong></td>
        <td><?= e($u['email']) ?></td>
        <td><?= e($u['phone'] ?? '—') ?></td>
        <td><span class="badge badge-info"><?= e($u['role_name']) ?></span></td>
        <td class="small"><?= e($u['position'] ?? '—') ?></td>
        <td class="small"><?= e(fmt_datetime($u['last_login_at'])) ?></td>
        <td>
          <?php if ((int)$u['id'] !== (int)$user['id']): ?>
          <form method="post" style="display:inline">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="toggle_active">
            <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
            <button type="submit" class="btn btn-small <?= $u['is_active'] ? 'btn-danger' : 'btn-success' ?>"><?= $u['is_active'] ? 'Deactivate' : 'Activate' ?></button>
          </form>
          <?php else: ?>
            <span class="small text-muted">(you)</span>
          <?php endif; ?>
        </td>
        <td><a href="<?= e(MANAGER_URL) ?>/users.php?edit=<?= (int)$u['id'] ?>" class="btn btn-small">Edit</a></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
