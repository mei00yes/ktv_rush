<?php
/**
 * KTV RUSH — Login
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/csrf.php';

start_secure_session();

if (is_logged_in()) {
    redirect(portal_home(current_user()['role_code']));
}

$PAGE_TITLE = 'Login';
$errors = [];
$email = '';

csrf_require();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if ($email === '' || $password === '') {
        $errors[] = 'Email and password are required.';
    } else {
        $user = attempt_login($email, $password);
        if ($user) {
            $redirect = (string)($_POST['redirect'] ?? '');
            if ($redirect && str_starts_with($redirect, '/')) {
                redirect($redirect);
            }
            redirect(portal_home($user['role_code']));
        }
        $errors[] = 'Invalid email or password.';
        audit_log('USER_LOGIN_FAILED', 'user', $email);
    }
}

$redirect_to = (string)($_GET['redirect'] ?? '');

require dirname(__DIR__) . '/includes/header.php';
?>

<div class="grid" style="max-width: 480px; margin: 2rem auto;">
  <div class="panel">
    <h1>Login</h1>

    <?php foreach ($errors as $err): ?>
      <div class="flash flash-error"><?= e($err) ?></div>
    <?php endforeach; ?>

    <form method="post" action="">
      <?= csrf_field() ?>
      <input type="hidden" name="redirect" value="<?= e($redirect_to) ?>">
      <div class="form-group">
        <label for="email">Email</label>
        <input type="email" id="email" name="email" value="<?= e($email) ?>" required autocomplete="email">
      </div>
      <div class="form-group">
        <label for="password">Password</label>
        <input type="password" id="password" name="password" required autocomplete="current-password">
      </div>
      <button type="submit" class="btn btn-primary btn-block">Sign In</button>
    </form>

    <p class="mt-2 small text-muted">
      No account? <a href="<?= e(PUBLIC_URL) ?>/register.php">Register here</a>.
    </p>
  </div>
</div>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
