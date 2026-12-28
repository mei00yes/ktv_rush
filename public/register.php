<?php
/**
 * KTV RUSH — Customer Registration
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/csrf.php';

start_secure_session();

if (is_logged_in()) {
    redirect(portal_home(current_user()['role_code']));
}

$PAGE_TITLE = 'Register';
$errors = [];
$old = ['full_name' => '', 'email' => '', 'phone' => '', 'address' => ''];

csrf_require();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['full_name'] = trim((string)($_POST['full_name'] ?? ''));
    $old['email']     = trim((string)($_POST['email'] ?? ''));
    $old['phone']     = trim((string)($_POST['phone'] ?? ''));
    $old['address']   = trim((string)($_POST['address'] ?? ''));
    $password         = (string)($_POST['password'] ?? '');
    $confirm          = (string)($_POST['password_confirm'] ?? '');

    if ($old['full_name'] === '') $errors[] = 'Full name is required.';
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'A valid email is required.';
    if ($old['phone'] === '') $errors[] = 'Phone number is required.';
    if (strlen($password) < 8) $errors[] = 'Password must be at least 8 characters.';
    if ($password !== $confirm) $errors[] = 'Passwords do not match.';

    if (!$errors) {
        $existing = db_val('SELECT id FROM users WHERE email = ?', [$old['email']]);
        if ($existing) {
            $errors[] = 'An account with this email already exists.';
        }
    }

    if (!$errors) {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $clientRoleId = db_val("SELECT id FROM roles WHERE code = 'client'");
            $userId = db_insert(
                'INSERT INTO users (email, password_hash, full_name, phone, role_id)
                 VALUES (?, ?, ?, ?, ?)',
                [$old['email'], password_hash($password, PASSWORD_BCRYPT), $old['full_name'], $old['phone'], $clientRoleId]
            );
            db_insert(
                'INSERT INTO customer_profiles (user_id, full_name, email, phone, address)
                 VALUES (?, ?, ?, ?, ?)',
                [$userId, $old['full_name'], $old['email'], $old['phone'], $old['address'] ?: null]
            );
            $pdo->commit();

            attempt_login($old['email'], $password);
            audit_log('USER_REGISTERED', 'user', $old['email']);
            flash('success', 'Welcome to KTV RUSH! Your account has been created.');
            redirect(PUBLIC_URL . '/my-bookings.php');
        } catch (Throwable $e) {
            $pdo->rollBack();
            $errors[] = 'Registration failed. Please try again.';
        }
    }
}

require dirname(__DIR__) . '/includes/header.php';
?>

<div class="grid" style="max-width: 520px; margin: 2rem auto;">
  <div class="panel">
    <h1>Create Account</h1>

    <?php foreach ($errors as $err): ?>
      <div class="flash flash-error"><?= e($err) ?></div>
    <?php endforeach; ?>

    <form method="post" action="">
      <?= csrf_field() ?>
      <div class="form-group">
        <label for="full_name">Full Name</label>
        <input type="text" id="full_name" name="full_name" value="<?= e($old['full_name']) ?>" required>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label for="email">Email</label>
          <input type="email" id="email" name="email" value="<?= e($old['email']) ?>" required>
        </div>
        <div class="form-group">
          <label for="phone">Phone</label>
          <input type="text" id="phone" name="phone" value="<?= e($old['phone']) ?>" required>
        </div>
      </div>
      <div class="form-group">
        <label for="address">Address (optional)</label>
        <input type="text" id="address" name="address" value="<?= e($old['address']) ?>">
      </div>
      <div class="form-row">
        <div class="form-group">
          <label for="password">Password</label>
          <input type="password" id="password" name="password" required minlength="8">
          <p class="form-hint">At least 8 characters.</p>
        </div>
        <div class="form-group">
          <label for="password_confirm">Confirm Password</label>
          <input type="password" id="password_confirm" name="password_confirm" required>
        </div>
      </div>
      <button type="submit" class="btn btn-primary btn-block">Create Account</button>
    </form>

    <p class="mt-2 small text-muted">
      Already have an account? <a href="<?= e(PUBLIC_URL) ?>/login.php">Sign in</a>.
    </p>
  </div>
</div>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
