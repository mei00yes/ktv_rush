<?php
/**
 * KTV RUSH — Logout
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';

start_secure_session();
logout();

flash('success', 'You have been logged out.');
redirect(PUBLIC_URL . '/index.php');
