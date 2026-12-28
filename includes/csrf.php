<?php
/**
 * KTV RUSH — CSRF Protection
 */

declare(strict_types=1);

require_once __DIR__ . '/auth.php';

start_secure_session();

function csrf_token(): string
{
    return $_SESSION['csrf_token'] ?? '';
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function csrf_validate(): bool
{
    $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    return hash_equals($_SESSION['csrf_token'] ?? '', $token);
}

function csrf_require(): void
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !csrf_validate()) {
        http_response_code(419);
        exit('Invalid or expired CSRF token. Please go back and try again.');
    }
}
