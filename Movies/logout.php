<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

logout_user();

// Session was destroyed; start a fresh one for the flash message
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
flash('success', 'You have been logged out.');
redirect(BASE_URL . '/index.php');
