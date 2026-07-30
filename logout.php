<?php
// ============================================================
// logout.php - Logout & Session Destruction
// ============================================================
// Destroys the current session completely and redirects the
// user back to the homepage. This ensures all authentication
// tokens are invalidated.
// ============================================================

require_once __DIR__ . '/config.php';

// --- Clear all session variables ---
$_SESSION = [];

// --- Delete the session cookie ---
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000, // Expire in the past
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}

// --- Destroy the session ---
session_destroy();

// --- Redirect to homepage ---
redirect(BASE_PATH);
