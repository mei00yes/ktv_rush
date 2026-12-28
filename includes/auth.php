<?php
/**
 * KTV RUSH — Session & Authentication
 */

declare(strict_types=1);

require_once __DIR__ . '/functions.php';

// ---------------------------------------------------------------------------
// Start secure session
// ---------------------------------------------------------------------------
function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    session_name(SESSION_NAME);
    session_set_cookie_params([
        'lifetime' => SESSION_LIFETIME,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    session_start();

    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
}

// ---------------------------------------------------------------------------
// Current user (cached per request)
// ---------------------------------------------------------------------------
function current_user(): ?array
{
    static $user = false;
    if ($user !== false) {
        return $user ?: null;
    }

    if (empty($_SESSION['user_id'])) {
        $user = null;
        return null;
    }

    $user = db_row(
        'SELECT u.id, u.email, u.full_name, u.phone, u.is_active, u.last_login_at,
                r.code AS role_code, r.name AS role_name
         FROM users u JOIN roles r ON r.id = u.role_id
         WHERE u.id = ? AND u.is_active = 1',
        [$_SESSION['user_id']]
    );

    if (!$user) {
        session_destroy();
        $user = null;
    }

    return $user;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function has_role(string ...$roles): bool
{
    $user = current_user();
    if (!$user) return false;
    return in_array($user['role_code'], $roles, true);
}

// ---------------------------------------------------------------------------
// Login / Logout
// ---------------------------------------------------------------------------
function attempt_login(string $email, string $password): ?array
{
    $user = db_row('SELECT * FROM users WHERE email = ? AND is_active = 1', [$email]);
    if (!$user) {
        return null;
    }
    if (!password_verify($password, $user['password_hash'])) {
        return null;
    }

    session_regenerate_id(true);
    $_SESSION['user_id'] = $user['id'];

    db_exec('UPDATE users SET last_login_at = ? WHERE id = ?', [now_datetime(), $user['id']]);

    $role = db_val('SELECT code FROM roles WHERE id = ?', [$user['role_id']]);
    audit_log('USER_LOGIN', 'user', $user['email'], 'Signed in.');

    return [
        'id'         => $user['id'],
        'email'      => $user['email'],
        'full_name'  => $user['full_name'],
        'role_code'  => $role,
    ];
}

function logout(): void
{
    $user = current_user();
    if ($user) {
        audit_log('USER_LOGOUT', 'user', $user['email']);
    }
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params['path'], $params['domain'],
            $params['secure'], $params['httponly']
        );
    }
    session_destroy();
}

// ---------------------------------------------------------------------------
// Access control
// ---------------------------------------------------------------------------
function require_login(): array
{
    $user = current_user();
    if (!$user) {
        flash('error', 'Please log in to continue.');
        redirect(PUBLIC_URL . '/login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
    }
    return $user;
}

function require_role(string ...$roles): array
{
    $user = require_login();
    if (!in_array($user['role_code'], $roles, true)) {
        http_response_code(403);
        $base = dirname(dirname(__DIR__));
        require $base . '/includes/header.php';
        echo '<div class="panel"><h1>Access Denied</h1><p>You do not have permission to view this page.</p></div>';
        require $base . '/includes/footer.php';
        exit;
    }
    return $user;
}

function portal_home(string $role): string
{
    return match ($role) {
        ROLE_ADMIN  => MANAGER_URL . '/index.php',
        ROLE_STAFF  => STAFF_URL . '/index.php',
        default     => PUBLIC_URL . '/my-bookings.php',
    };
}
